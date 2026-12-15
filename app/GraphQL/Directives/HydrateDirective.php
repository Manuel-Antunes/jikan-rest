<?php

namespace App\GraphQL\Directives;

use App\Concerns\Hydratable;
use App\GraphQL\BatchLoaders\HydrationLoader;
use GraphQL\Language\AST\TypeDefinitionNode;
use GraphQL\Language\AST\TypeExtensionNode;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Schema\AST\ASTHelper;
use Nuwave\Lighthouse\Schema\AST\DocumentAST;
use Nuwave\Lighthouse\Schema\Directives\BaseDirective;
use Nuwave\Lighthouse\Schema\Values\FieldValue;
use Nuwave\Lighthouse\Support\Contracts\FieldMiddleware;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;
use Nuwave\Lighthouse\Support\Contracts\TypeExtensionManipulator;
use Nuwave\Lighthouse\Support\Contracts\TypeManipulator;

final class HydrateDirective extends BaseDirective implements FieldMiddleware, TypeExtensionManipulator, TypeManipulator
{
    public static function definition(): string
    {
        return /** @lang GraphQL */ <<<'GRAPHQL'
"""
Loads the document of an entity (an Anime, Manga, Character... model) before the field resolves, unless the node already
knows the field. A node that is not such a model (a citation inside another document, an array) resolves as it is.
Used upon an object, it applies to all fields within.
"""
directive @hydrate on FIELD_DEFINITION | OBJECT
GRAPHQL;
    }

    public function manipulateTypeDefinition(DocumentAST &$documentAST, TypeDefinitionNode &$typeDefinition): void
    {
        ASTHelper::addDirectiveToFields($this->directiveNode, $typeDefinition); // @phpstan-ignore argument.type
    }

    public function manipulateTypeExtension(DocumentAST &$documentAST, TypeExtensionNode &$typeExtension): void
    {
        ASTHelper::addDirectiveToFields($this->directiveNode, $typeExtension); // @phpstan-ignore argument.type
    }

    public function handleField(FieldValue $fieldValue): void
    {
        $field = $fieldValue->getFieldName();

        $fieldValue->wrapResolver(fn (callable $resolver): \Closure => function (mixed $root, array $args, GraphQLContext $context, ResolveInfo $info) use ($resolver, $field) {
            if (! is_object($root) || ! in_array(Hydratable::class, class_uses_recursive($root), true) || $root->knows($field)) {
                return $resolver($root, $args, $context, $info);
            }

            // one loader per level of the query; the class keeps animes and mangas of a Work list apart
            $loader = BatchLoaderRegistry::instance(
                [...array_slice($info->path, 0, -1), $root::class],
                static fn (): HydrationLoader => new HydrationLoader($root::class),
            );

            return $loader
                ->load($root, needsDetail: ! $root->knowsFromSummary($field))
                ->then(fn ($hydrated) => $resolver($hydrated, $args, $context, $info));
        });
    }
}
