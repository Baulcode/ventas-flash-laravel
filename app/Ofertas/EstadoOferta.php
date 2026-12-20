<?php

namespace App\Ofertas;

enum EstadoOferta: string
{
    case Programada = 'programada';
    case Activa = 'activa';
    case Finalizada = 'finalizada';
    case Pausada = 'pausada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::Activa => 'Activa',
            self::Finalizada => 'Finalizada',
            self::Pausada => 'Pausada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Programada => 'info',
            self::Activa => 'success',
            self::Finalizada => 'secondary',
            self::Pausada => 'warning',
        };
    }
}
