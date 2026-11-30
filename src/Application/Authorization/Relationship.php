<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Authorization;

/**
 * One relationship of the authorization model: this resource, this relation, this subject.
 *
 * A subject is one object (`user:alice`) or every object standing in a relation of one (`role:rol_…#member`,
 * everybody holding that role). A condition names one the model declares, with the context the relationship
 * carries; the rest of it comes from the request when the question is asked.
 */
final readonly class Relationship
{
    /** @param array<string, mixed> $conditionContext */
    private function __construct(
        public string $resourceType,
        public string $resourceId,
        public string $relation,
        public string $subjectType,
        public string $subjectId,
        public ?string $subjectRelation = null,
        public ?string $conditionName = null,
        public array $conditionContext = [],
    ) {
    }

    public static function of(
        string $resourceType,
        string $resourceId,
        string $relation,
        string $subjectType,
        string $subjectId,
    ): self {
        return new self($resourceType, $resourceId, $relation, $subjectType, $subjectId);
    }

    /**
     * Whether this is the same relationship as the other, whatever either carries as a condition: a resource, a
     * relation and a subject are what names one (Clavia's guide, *Writing relationships*).
     */
    public function isSameAs(self $other): bool
    {
        return $this->resourceType === $other->resourceType
            && $this->resourceId === $other->resourceId
            && $this->relation === $other->relation
            && $this->subjectType === $other->subjectType
            && $this->subjectId === $other->subjectId
            && $this->subjectRelation === $other->subjectRelation;
    }

    /** Everybody standing in `$relation` of the subject, rather than the subject itself. */
    public function ofEveryone(string $relation): self
    {
        return new self(
            $this->resourceType,
            $this->resourceId,
            $this->relation,
            $this->subjectType,
            $this->subjectId,
            $relation,
            $this->conditionName,
            $this->conditionContext,
        );
    }

    /** @param array<string, mixed> $context */
    public function under(string $condition, array $context): self
    {
        return new self(
            $this->resourceType,
            $this->resourceId,
            $this->relation,
            $this->subjectType,
            $this->subjectId,
            $this->subjectRelation,
            $condition,
            $context,
        );
    }
}
