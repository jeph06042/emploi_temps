<?php
declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/** Refus pour une raison métier (conflit, statut incompatible…). Les détails sont destinés à l'utilisateur. */
final class RegleMetierException extends RuntimeException
{
    /** @param string[] $details */
    public function __construct(string $message, private array $details = [])
    {
        parent::__construct($message);
    }

    public function details(): array
    {
        return $this->details;
    }
}
