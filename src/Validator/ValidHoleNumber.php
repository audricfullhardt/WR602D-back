<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
class ValidHoleNumber extends Constraint
{
    public string $message = 'Le numéro de trou "{{ value }}" est invalide : il doit être compris entre 1 et 18.';

    public int $min = 1;
    public int $max = 18;
}
