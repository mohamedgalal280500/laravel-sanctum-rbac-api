<?php

namespace Tests;

use cebe\openapi\spec\OpenApi;
use Illuminate\Http\Request;
use League\OpenAPIValidation\PSR7\Exception\ValidationFailed;
use League\OpenAPIValidation\PSR7\OperationAddress;
use League\OpenAPIValidation\PSR7\PathFinder;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Assert;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Response;

final class OpenApiContract
{
    private static ?ValidatorBuilder $builder = null;

    public static function assertMatches(Request $request, Response $response): void
    {
        $label = "{$request->method()} {$request->path()} ({$response->getStatusCode()})";
        $operations = (new PathFinder(self::schema(), '/'.$request->path(), $request->method()))->search();

        if ($operations === []) {
            // Only addresses that do not exist may be missing.
            Assert::assertContains($response->getStatusCode(), [404, 405], "{$label} is missing from docs/openapi.yaml.");

            return;
        }

        $psr17 = new Psr17Factory;
        $psr7 = new PsrHttpFactory($psr17, $psr17, $psr17, $psr17);

        try {
            self::builder()->getResponseValidator()->validate(new OperationAddress($operations[0]->path(), $operations[0]->method()), $psr7->createResponse($response));

            // Requests the API accepts must be valid according to the documentation too.
            if ($response->isSuccessful()) {
                self::builder()->getServerRequestValidator()->validate($psr7->createRequest($request));
            }
        } catch (ValidationFailed $exception) {
            $reasons = [];

            for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
                $reasons[] = $cause->getMessage();
            }

            Assert::fail("{$label} does not match docs/openapi.yaml:\n- ".implode("\n- ", $reasons));
        }
    }

    public static function schema(): OpenApi
    {
        return self::builder()->getResponseValidator()->getSchema();
    }

    private static function builder(): ValidatorBuilder
    {
        return self::$builder ??= (new ValidatorBuilder)->fromYamlFile(dirname(__DIR__).'/docs/openapi.yaml');
    }
}
