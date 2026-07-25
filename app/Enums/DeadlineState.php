<?php

namespace App\Enums;

/**
 * The single semáforo de prazo, derived at runtime — never stored (a stored
 * copy would drift from reality as days pass). Values match the CSS tokens
 * `--color-deadline-*` and the TS `DeadlineState` type.
 */
enum DeadlineState: string
{
    case Danger = 'danger';   // vencido ou vence hoje
    case Warning = 'warning'; // vence em ≤ 7 dias
    case Ok = 'ok';           // em dia (> 7 dias)
}
