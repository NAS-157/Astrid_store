<?php
// SOLO PARA PRUEBAS. Reemplaza a Webpay: nunca llama a Transbank.
// El escenario ("aprobado", "rechazado", "monto_distinto") se lee de tests/tmp/escenario.txt.
$GLOBALS['WEBPAY_SIMULADO'] = new class {
    private function dir(): string { $d = __DIR__ . '/tmp'; @mkdir($d, 0777, true); return $d; }
    public function crear(string $orden, string $sesion, int $monto, string $retorno): array {
        $token = 'SIM' . bin2hex(random_bytes(20));
        file_put_contents($this->dir() . "/$token.json", json_encode(['orden' => $orden, 'monto' => $monto, 'retorno' => $retorno]));
        return ['token' => $token, 'url' => 'https://webpay.simulado.test/pagar'];
    }
    public function confirmar(string $token): array {
        $f = $this->dir() . "/$token.json";
        if (!is_file($f)) throw new RuntimeException('token desconocido');
        $tx = json_decode(file_get_contents($f), true);
        if (is_file($this->dir() . "/$token.confirmado")) throw new RuntimeException('transacción ya confirmada');
        file_put_contents($this->dir() . "/$token.confirmado", '1');
        $esc = trim((string)@file_get_contents($this->dir() . '/escenario.txt')) ?: 'aprobado';
        $ok = in_array($esc, ['aprobado', 'monto_distinto'], true);
        return [
            'aprobada' => $ok, 'estado' => $ok ? 'AUTHORIZED' : 'FAILED', 'codigo_resp' => $ok ? 0 : -1,
            'autorizacion' => $ok ? '1213' : '', 'monto' => $esc === 'monto_distinto' ? $tx['monto'] - 1 : $tx['monto'],
            'orden' => $tx['orden'], 'tarjeta' => '6623', 'tipo_pago' => 'VN',
        ];
    }
};
