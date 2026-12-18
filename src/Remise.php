<?php

namespace Bungalows;

class Remise
{
    public function remise(string $arrive, string $depart): string{
        $ecart = Dates::ecartJours($depart, $arrive);

        if($ecart >= 14){
            return 'remise 15%';
        }
        if($ecart >= 7){
            return 'remise 10%';
        }
        return 'remise 0%';
    }
}