<?php
// Lista oficial de regiones y comunas de Chile (backend/lib/comunas.json).
// La usa la API pública (api/comunas.php) para llenar el formulario y pedido_crear.php
// para comprobar que la comuna del despacho existe.

function comunas_por_region(): array {
    static $lista = null;
    if ($lista === null) {
        $lista = json_decode((string)file_get_contents(__DIR__ . '/comunas.json'), true);
        if (!is_array($lista)) throw new RuntimeException('No se pudo leer lib/comunas.json');
    }
    return $lista;
}

// Compara sin importar mayúsculas, tildes ni espacios de más ("ñuñoa" == "Ñuñoa" == "nunoa").
function normalizar_comuna(string $texto): string {
    $mapa = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n'];
    $texto = strtr(mb_strtolower(trim($texto), 'UTF-8'), $mapa);
    return preg_replace('/\s+/', ' ', $texto);
}

// Devuelve el nombre oficial de la comuna, o null si no existe.
function buscar_comuna(string $texto): ?string {
    $buscada = normalizar_comuna($texto);
    if ($buscada === '') return null;
    foreach (comunas_por_region() as $region) {
        foreach ($region['comunas'] as $comuna) {
            if (normalizar_comuna($comuna) === $buscada) return $comuna;
        }
    }
    return null;
}

// Devuelve la región a la que pertenece una comuna, o null si la comuna no está en la lista
// (por ejemplo, en pedidos antiguos escritos a mano).
function region_de_comuna(string $texto): ?string {
    $buscada = normalizar_comuna($texto);
    if ($buscada === '') return null;
    foreach (comunas_por_region() as $region) {
        foreach ($region['comunas'] as $comuna) {
            if (normalizar_comuna($comuna) === $buscada) return $region['region'];
        }
    }
    return null;
}
