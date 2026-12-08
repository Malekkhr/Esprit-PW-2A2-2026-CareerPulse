<?php
declare(strict_types=1);
namespace CareerPulse\Controllers;

use CareerPulse\Models\PromotionModel;

final class PromotionController extends DatabaseController
{
    public function index(): void
    {
        $this->render('front', 'promotions', 'Promotions', 'promotions', [
            'promotions' => (new PromotionModel($this->db))->available(),
        ]);
    }
}
