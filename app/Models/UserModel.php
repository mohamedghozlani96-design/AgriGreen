<?php
declare(strict_types=1);

final class UserModel
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        public readonly string $password
    ) {}
}
