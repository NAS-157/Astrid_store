<?php
use Transbank\Webpay\WebpayPlus;
use Transbank\Webpay\WebpayPlus\Transaction;

// Capa delgada sobre el SDK oficial de Transbank (transbank/transbank-sdk 5.x, Webpay Plus).
// Los endpoints solo hablan con webpay_servicio(); así el resto del código no depende del SDK
// y las pruebas automáticas pueden usar un simulador en vez de llamar a Transbank.

class WebpayReal
{
    private Transaction $transaccion;

    public function __construct(array $env)
    {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Falta instalar las dependencias: ejecuta "composer install" en la carpeta backend.');
        }
        require_once $autoload;

        if (($env['WEBPAY_ENV'] ?? 'integracion') === 'produccion') {
            $codigo = trim((string)($env['WEBPAY_COMMERCE_CODE'] ?? ''));
            $clave = trim((string)($env['WEBPAY_API_KEY'] ?? ''));
            if ($codigo === '' || $clave === '') {
                throw new RuntimeException('Webpay en producción necesita WEBPAY_COMMERCE_CODE y WEBPAY_API_KEY en el .env.');
            }
            $this->transaccion = Transaction::buildForProduction($clave, $codigo);
        } else {
            // Credenciales públicas de prueba de Transbank: no se mueve dinero real.
            $this->transaccion = Transaction::buildForIntegration(
                WebpayPlus::INTEGRATION_API_KEY,
                WebpayPlus::INTEGRATION_COMMERCE_CODE
            );
        }
    }

    /** Crea la transacción. Devuelve ['token' => ..., 'url' => ...]. */
    public function crear(string $ordenCompra, string $idSesion, int $monto, string $urlRetorno): array
    {
        $r = $this->transaccion->create($ordenCompra, $idSesion, $monto, $urlRetorno);
        return ['token' => $r->getToken(), 'url' => $r->getUrl()];
    }

    /** Confirma la transacción con Transbank y devuelve los datos que nos interesan. */
    public function confirmar(string $token): array
    {
        $r = $this->transaccion->commit($token);
        $codigoRespuesta = $r->getResponseCode();
        return [
            'aprobada'     => $r->getStatus() === 'AUTHORIZED' && $codigoRespuesta === 0,
            'estado'       => (string)$r->getStatus(),
            'codigo_resp'  => $codigoRespuesta,
            'autorizacion' => (string)$r->getAuthorizationCode(),
            'monto'        => (int)$r->getAmount(),
            'orden'        => (string)$r->getBuyOrder(),
            'tarjeta'      => substr(preg_replace('/\D/', '', (string)$r->getCardNumber()), -4),
            'tipo_pago'    => (string)$r->getPaymentTypeCode(),
        ];
    }
}

/** Devuelve el servicio de pagos. En las pruebas automáticas se reemplaza por un simulador. */
function webpay_servicio()
{
    global $env;
    if (isset($GLOBALS['WEBPAY_SIMULADO'])) return $GLOBALS['WEBPAY_SIMULADO'];
    return new WebpayReal($env);
}

/** Dirección del front a la que se envía a la clienta cuando termina el pago. */
function url_resultado_pago(string $codigo, string $resultado): string
{
    global $env;
    $fija = trim((string)($env['RESULTADO_URL'] ?? ''));
    if ($fija === '') {
        $base = rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')))), '/');
        $fija = $base . '/frontend/pago_resultado.html';
    }
    return $fija . (str_contains($fija, '?') ? '&' : '?')
         . http_build_query(['codigo' => $codigo, 'resultado' => $resultado]);
}
