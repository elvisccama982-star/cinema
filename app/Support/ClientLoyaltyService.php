<?php

namespace App\Support;

use App\Models\Alquiler;
use App\Models\Cliente;

class ClientLoyaltyService
{
    public const REQUIRED_PAID_VISITS = 5;

    public static function emptyStatus(): array
    {
        return [
            'has_client' => false,
            'required_visits' => self::REQUIRED_PAID_VISITS,
            'paid_visits' => 0,
            'earned_rewards' => 0,
            'free_visits_used' => 0,
            'available_rewards' => 0,
            'cycle_progress' => 0,
            'visits_to_next_reward' => self::REQUIRED_PAID_VISITS,
            'can_redeem' => false,
            'summary' => 'Selecciona un cliente guardado para revisar su fidelizacion.',
        ];
    }

    public static function status(?Cliente $cliente): array
    {
        if (! $cliente?->exists) {
            return self::emptyStatus();
        }

        $paidVisits = Alquiler::query()
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'pagado')
            ->where(function ($query) {
                $query->whereNull('is_cumple')->orWhere('is_cumple', false);
            })
            ->where(function ($query) {
                $query->whereNull('is_loyalty_reward')->orWhere('is_loyalty_reward', false);
            })
            ->count();

        $freeVisitsUsed = Alquiler::query()
            ->where('cliente_id', $cliente->id)
            ->where('is_loyalty_reward', true)
            ->count();

        $earnedRewards = intdiv($paidVisits, self::REQUIRED_PAID_VISITS);
        $availableRewards = max(0, $earnedRewards - $freeVisitsUsed);
        $cycleProgress = $availableRewards > 0
            ? self::REQUIRED_PAID_VISITS
            : ($paidVisits % self::REQUIRED_PAID_VISITS);
        $visitsToNextReward = $availableRewards > 0
            ? 0
            : ($cycleProgress === 0 ? self::REQUIRED_PAID_VISITS : self::REQUIRED_PAID_VISITS - $cycleProgress);

        return [
            'has_client' => true,
            'required_visits' => self::REQUIRED_PAID_VISITS,
            'paid_visits' => $paidVisits,
            'earned_rewards' => $earnedRewards,
            'free_visits_used' => $freeVisitsUsed,
            'available_rewards' => $availableRewards,
            'cycle_progress' => $cycleProgress,
            'visits_to_next_reward' => $visitsToNextReward,
            'can_redeem' => $availableRewards > 0,
            'summary' => $availableRewards > 0
                ? 'Este cliente ya tiene una visita gratis disponible.'
                : 'Le faltan ' . $visitsToNextReward . ' visita(s) pagada(s) para su proxima cortesia.',
        ];
    }
}
