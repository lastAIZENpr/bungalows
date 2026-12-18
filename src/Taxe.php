<?php

namespace Bungalows;

class Taxe
{
    public function taxesejour(int $nombreadulte, int $nombrejours):int
    {
        $taxe = 2000;
        $payeradulte = $nombreadulte * $taxe;
        $totalapayer = 0;
        if($nombrejours <= 7){
            $totalapayer = $payeradulte * $nombrejours;
            return $totalapayer;
        }
        $totalapayer = $payeradulte * 7;
        return $totalapayer;
    }
}