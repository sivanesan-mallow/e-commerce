<?php

namespace App\Support\Scramble\InferExtensions;

use App\Http\Responses\APIResponse;
use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralIntegerType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\MixedType;
use Dedoc\Scramble\Support\Type\Type;

class ApiResponseHelpersExtension implements FunctionReturnTypeExtension
{
    public function shouldHandle(string $name): bool
    {
        return in_array($name, ['api_success', 'api_error'], true);
    }

    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        return match ($event->name) {
            'api_success' => $this->makeSuccessResponse($event),
            'api_error' => $this->makeErrorResponse($event),
            default => null,
        };
    }

    private function makeSuccessResponse(FunctionCallEvent $event): Generic
    {
        return new Generic(APIResponse::class, [
            new KeyedArrayType([
                new ArrayItemType_('status', new LiteralStringType('success')),
                new ArrayItemType_('message', $event->getArg('message', 1, new LiteralStringType('Success'))),
                new ArrayItemType_('data', $event->getArg('data', 0, new MixedType)),
            ]),
            $this->normalizeStatus($event->getArg('status', 2, new LiteralIntegerType(200)), 200),
            new ArrayType,
        ]);
    }

    private function makeErrorResponse(FunctionCallEvent $event): Generic
    {
        return new Generic(APIResponse::class, [
            new KeyedArrayType([
                new ArrayItemType_('status', new LiteralStringType('error')),
                new ArrayItemType_('message', $event->getArg('message', 0, new LiteralStringType('Error'))),
                new ArrayItemType_('error_code', $event->getArg('errorCode', 3, new MixedType), true),
                new ArrayItemType_('errors', $event->getArg('errors', 2, new MixedType), true),
            ]),
            $this->normalizeStatus($event->getArg('status', 1, new LiteralIntegerType(400)), 400),
            new ArrayType,
        ]);
    }

    private function normalizeStatus(Type $type, int $default): Type
    {
        return $type instanceof LiteralIntegerType ? $type : new LiteralIntegerType($default);
    }
}
