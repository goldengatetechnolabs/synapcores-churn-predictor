<?php

namespace Database\Factories;

use App\Models\LoyaltyMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyMember>
 */
class LoyaltyMemberFactory extends Factory
{

protected $model = LoyaltyMember::class;

    // -------------------------------------------------------------------------
    // Tier weights: distribution across the 5 000–10 000 seed rows.
    // Realistic loyalty pyramids are bottom-heavy.
    // -------------------------------------------------------------------------
    private const TIER_WEIGHTS = [
        'Bronze'   => 45,   // 45 %
        'Silver'   => 30,   // 30 %
        'Gold'     => 18,   // 18 %
        'Platinum' =>  7,   //  7 %
    ];

    // -------------------------------------------------------------------------
    // Per-tier behavioural ranges
    // -------------------------------------------------------------------------
    private const TIER_PROFILES = [
        'Bronze' => [
            'tenure_months' => [1,  36],
            'visits_active' => [2,  10],    // visits_30d when engaged
            'visits_low'    => [0,   2],    // visits_30d when churning
            'spend_active'  => [20,  150],
            'spend_low'     => [0,   25],
            'churn_rate'    => 0.35,        // 35 % of Bronze rows are churned
        ],
        'Silver' => [
            'tenure_months' => [6,  60],
            'visits_active' => [4,  16],
            'visits_low'    => [0,   3],
            'spend_active'  => [80,  400],
            'spend_low'     => [0,   50],
            'churn_rate'    => 0.22,
        ],
        'Gold' => [
            'tenure_months' => [12, 84],
            'visits_active' => [8,  25],
            'visits_low'    => [0,   4],
            'spend_active'  => [250, 1200],
            'spend_low'     => [0,  120],
            'churn_rate'    => 0.12,
        ],
        'Platinum' => [
            'tenure_months' => [24, 120],
            'visits_active' => [15, 40],
            'visits_low'    => [0,   5],
            'spend_active'  => [800, 5000],
            'spend_low'     => [0,  300],
            'churn_rate'    => 0.06,
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // 1. Pick a tier according to the weighted distribution.
        $tier    = $this->weightedTier();
        $profile = self::TIER_PROFILES[$tier];

        // 2. Decide churn label first — this drives every other field.
        $churned = $this->faker->boolean(intval($profile['churn_rate'] * 100));

        // 3. Generate behavioural fields that are *consistent* with the label.
        if ($churned) {
            // --- Churned member: low engagement --------------------------------
            $visits30d = $this->faker->numberBetween(...$profile['visits_low']);
            $spend30d  = $this->faker->randomFloat(
                2,
                $profile['spend_low'][0],
                $profile['spend_low'][1]
            );

            // last visit is older (14–90 days ago) and must be consistent
            // with the low visit count above.
            $lastVisitDaysAgo = $visits30d === 0
                ? $this->faker->numberBetween(31, 365)   // never visited in 30d
                : $this->faker->numberBetween(14, 30);

        } else {
            // --- Active member: healthy engagement -----------------------------
            $visits30d = $this->faker->numberBetween(...$profile['visits_active']);
            $spend30d  = $this->faker->randomFloat(
                2,
                $profile['spend_active'][0],
                $profile['spend_active'][1]
            );

            // last visit is recent (0–10 days ago)
            $lastVisitDaysAgo = $this->faker->numberBetween(0, 10);
        }

        // 4. Tenure — independent of churn label but bounded per tier.
        $tenureMonths = $this->faker->numberBetween(...$profile['tenure_months']);

        // 5. Add a small amount of noise so the model is not perfectly
        //    linearly separable (real data is never clean).
        // ~5 % of rows get "contradictory" stats — this prevents overfitting
        // and makes generalisation easier to verify.
        if ($this->faker->boolean(5)) {
            $visits30d = $this->faker->numberBetween(0, $profile['visits_active'][1]);
            $spend30d  = $this->faker->randomFloat(
                2,
                $profile['spend_low'][0],
                $profile['spend_active'][1]
            );
        }

        return [
            'tier'          => $tier,
            'tenure_months' => $tenureMonths,
            'visits_30d'    => $visits30d,
            'spend_30d'     => $spend30d,
            'last_visit_at' => now()->subDays($lastVisitDaysAgo)
                                    ->subHours($this->faker->numberBetween(0, 23)),
            'churned'       => $churned,
        ];
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Returns a tier string sampled according to TIER_WEIGHTS.
     * Implemented manually so we don't need an external package.
     */
    private function weightedTier(): string
    {
        $total  = array_sum(self::TIER_WEIGHTS);
        $roll   = $this->faker->numberBetween(1, $total);
        $cursor = 0;

        foreach (self::TIER_WEIGHTS as $tier => $weight) {
            $cursor += $weight;
            if ($roll <= $cursor) {
                return $tier;
            }
        }

        return 'Bronze'; // unreachable, but satisfies static analysis
    }
}
