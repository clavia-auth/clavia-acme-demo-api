<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Application\Provisioning;

use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Application\Provisioning\AuthorizationBlueprint;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_keys;
use function json_decode;
use function json_encode;
use function dirname;
use function file_get_contents;
use function is_array;
use function str_contains;

use const JSON_THROW_ON_ERROR;

/**
 * The model the API sends, against the names the code uses. A relation renamed in one and not the other is a
 * question Clavia refuses at run time; this says so at build time instead.
 */
final class AuthorizationModelTest extends TestCase
{
    /**
     * The model as the file holds it, read into arrays for the assertions. What is sent is objects — `{"this": {}}`
     * is not `"this": []`, and {@see AuthorizationBlueprint} is what keeps them that way.
     *
     * @return array<string, mixed>
     */
    private static function model(): array
    {
        $model = AuthorizationBlueprint::fromFile(self::path())->model;
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode(json_encode($model, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }

    private static function path(): string
    {
        return dirname(__DIR__, 4) . '/resources/authorization/acme.json';
    }

    public function testEveryEmptyMemberOfTheModelIsAnObject(): void
    {
        $model = AuthorizationBlueprint::fromFile(self::path())->model;

        // PHP's empty array is a JSON array, and a model is full of `{"this": {}}`: read as arrays and sent back,
        // it becomes `"this": []`, which OpenFGA refuses. This says the blueprint keeps objects objects.
        self::assertStringContainsString('"this":{}', (string) json_encode($model, JSON_THROW_ON_ERROR));
    }

    public function testItIsASchemaOnePointOneModelDeclaringTheTypesTheDemoUses(): void
    {
        $model = self::model();
        self::assertSame('1.1', $model['schema_version'] ?? null);
        $types = $model['type_definitions'] ?? null;
        self::assertIsArray($types);

        self::assertSame(
            ['user', 'role', AcmeBlueprint::TEAM, AcmeBlueprint::COMPANY, AcmeBlueprint::REPORT],
            array_column($types, 'type'),
        );
    }

    public function testClaviasOwnTypesAreInClaviasShape(): void
    {
        $role = self::typeOf('role');

        // Clavia writes who holds a role, from its own roles; a model may declare it only as `member: [user]`.
        self::assertSame(['member'], array_keys(self::relationsOf($role)));
        self::assertSame(
            [['type' => 'user']],
            self::metadataOf($role)['member']['directly_related_user_types'] ?? null,
        );
        self::assertSame([], self::relationsOf(self::typeOf('user')));
    }

    public function testAReportDeclaresEveryRelationTheApiNames(): void
    {
        $relations = array_keys(self::relationsOf(self::typeOf(AcmeBlueprint::REPORT)));

        foreach (
            [
                AcmeBlueprint::EMPLOYEE,
                AcmeBlueprint::OWNER_TEAM,
                AcmeBlueprint::COMPANY,
                AcmeBlueprint::WRITER,
                AcmeBlueprint::VIEWER,
                AcmeBlueprint::DECIDER,
            ] as $relation
        ) {
            self::assertContains($relation, $relations);
        }
    }

    public function testDecidingIsNeverTheEmployeesOwn(): void
    {
        $decider = self::relationsOf(self::typeOf(AcmeBlueprint::REPORT))[AcmeBlueprint::DECIDER] ?? null;
        self::assertIsArray($decider);

        // `but not employee`: the rule the scope answers could only state in PHP is in the model here.
        self::assertSame(
            ['computedUserset' => ['relation' => AcmeBlueprint::EMPLOYEE]],
            $decider['difference']['subtract'] ?? null,
        );
    }

    public function testTheAmountIsAConditionTheRelationshipAndTheRequestShareHalfOfEach(): void
    {
        /** @var mixed $condition */
        $condition = self::model()['conditions']['large_amount'] ?? null;
        self::assertIsArray($condition);
        /** @var mixed $expression */
        $expression = $condition['expression'] ?? null;
        /** @var mixed $parameters */
        $parameters = $condition['parameters'] ?? null;
        self::assertIsArray($parameters);

        self::assertSame('amount >= threshold', $expression);
        foreach (['amount', 'threshold'] as $name) {
            /** @var mixed $parameter */
            $parameter = $parameters[$name] ?? null;
            self::assertIsArray($parameter);
            self::assertSame('TYPE_NAME_INT', $parameter['type_name'] ?? null);
        }
    }

    public function testTheReadableModelNamesTheSameRelations(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4) . '/resources/authorization/acme.fga');

        foreach ([AcmeBlueprint::VIEWER, AcmeBlueprint::WRITER, AcmeBlueprint::DECIDER, 'large_amount'] as $name) {
            self::assertTrue(str_contains($source, $name), $name . ' is not in acme.fga.');
        }
    }

    /** @return array<string, mixed> */
    private static function typeOf(string $name): array
    {
        /** @var list<array<string, mixed>> $types */
        $types = self::model()['type_definitions'];
        foreach ($types as $type) {
            if (($type['type'] ?? null) === $name) {
                return $type;
            }
        }

        self::fail('The model declares no ' . $name . '.');
    }

    /**
     * @param array<string, mixed> $type
     * @return array<string, mixed>
     */
    private static function relationsOf(array $type): array
    {
        $relations = $type['relations'] ?? [];
        self::assertIsArray($relations);

        /** @var array<string, mixed> $relations */
        return $relations;
    }

    /**
     * @param array<string, mixed> $type
     * @return array<string, mixed>
     */
    private static function metadataOf(array $type): array
    {
        $metadata = $type['metadata']['relations'] ?? [];
        self::assertIsArray($metadata);

        /** @var array<string, mixed> $metadata */
        return $metadata;
    }
}
