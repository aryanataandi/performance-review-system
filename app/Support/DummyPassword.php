<?php

namespace App\Support;

class DummyPassword
{
    public static function value(): string
    {
        return (string) config('dummy.password', 'password');
    }
}
