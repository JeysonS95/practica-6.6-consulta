<?php
// validar_cedula_ws.php - Servicio Web para validación de Cédula

header('Content-Type: application/json');

// Función principal que implementa el Módulo 10 para la cédula dominicana
function validarCedulaDominicana($cedula) {
    // 1. Limpiar y validar longitud (debe tener exactamente 11 dígitos)
    $cedula = preg_replace('/[^0-9]/', '', $cedula);
    if (strlen($cedula) !== 11) {
        return ['valido' => false, 'mensaje' => 'La cédula debe tener 11 dígitos.'];
    }

    $numero = substr($cedula, 0, 10); // Los primeros 10 dígitos (el número)
    $digitoVerificador = (int)substr($cedula, 10, 1); // El último dígito (el verificador)
    $suma = 0;
    
    // La secuencia de multiplicación es 2, 1, 2, 1... empezando desde la DERECHA
    // Vamos a iterar de izquierda a derecha para simplificar el índice
    for ($i = 0; $i < 10; $i++) {
        $digito = (int)$numero[$i];
        
        // Multiplicador alterno: 2 para el índice par (0, 2, 4...) o impar (1, 3, 5...)
        // El algoritmo real de la cédula es complejo, pero este bucle simplifica la secuencia 2-1-2-1...
        // La implementación más común para el algoritmo de la JCE usa el índice (10 - $i) % 2
        // Pero para ser consistente con la lógica conocida:
        
        // El factor 2 va en las posiciones 0, 2, 4, 6, 8 (índice 0-9)
        $multiplicador = ($i % 2 === 0) ? 2 : 1;
        
        // **Ajuste para la JCE (Comité Central Electoral):**
        // La secuencia de 2-1-2-1... en la cédula dominicana comienza en la derecha.
        // Aquí vamos a usar la lógica más precisa, donde el último dígito *del número* (índice 9) se multiplica por 2
        
        // Corregimos el multiplicador para replicar la lógica correcta de DERECHA a IZQUIERDA
        $multiplicador_jce = (10 - $i) % 2 + 1; // Genera la secuencia 2, 1, 2, 1... de DERECHA a IZQUIERDA

        $resultado = $digito * $multiplicador_jce;
        
        // Sumar los dígitos si el resultado es mayor o igual a 10 (ej: 12 -> 1 + 2 = 3)
        if ($resultado >= 10) {
            $suma += ($resultado % 10) + floor($resultado / 10);
        } else {
            $suma += $resultado;
        }
    }

    // 2. Encontrar el próximo múltiplo de 10
    $proximoMultiploDiez = ceil($suma / 10) * 10;
    
    // 3. Calcular el dígito verificador esperado
    $verificadorEsperado = $proximoMultiploDiez - $suma;
    
    // Si la suma es un múltiplo de 10, el verificador es 0 (10-10=0)
    if ($verificadorEsperado == 10) {
        $verificadorEsperado = 0;
    }

    // 4. Comparar
    if ($verificadorEsperado === $digitoVerificador) {
        return ['valido' => true, 'mensaje' => 'Cédula válida (Módulo 10).'];
    } else {
        return ['valido' => false, 'mensaje' => "Cédula inválida. El dígito verificador correcto es $verificadorEsperado."];
    }
}

// =======================================================
// Lógica de Consumo del Servicio Web
// =======================================================

// Acepta datos tanto por GET como por POST
$cedula = $_REQUEST['cedula'] ?? null;

if ($cedula) {
    $resultado = validarCedulaDominicana($cedula);
} else {
    // Si no se envía el parámetro 'cedula'
    http_response_code(400); // Bad Request
    $resultado = [
        'valido' => false, 
        'mensaje' => 'Error: Debe proporcionar el parámetro "cedula" en la solicitud.',
        'ejemplo' => 'http://localhost/practica_web/validar_cedula_ws.php?cedula=00112345678'
    ];
}

echo json_encode($resultado);
?>