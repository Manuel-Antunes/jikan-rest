<?php

namespace App\Concerns;

use App\Http\HttpHelper;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\Hidden;

trait HasRequestFingerprint
{
    #[Hidden]
    protected ?string $fingerprint = null;

    public static function fromRequest(Request $request): static
    {
        /** @var static $data */
        $data = static::factory()
            ->withoutMagicalCreation()
            ->from($request);

        $data->fingerprint = HttpHelper::resolveRequestFingerprint($request);

        return $data;
    }

    public function getFingerprint(): ?string
    {
        return $this->fingerprint;
    }
}
