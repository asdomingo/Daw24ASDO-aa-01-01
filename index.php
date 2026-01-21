<?php
// Obtenemos la API Key desde la variable de entorno del sistema
$api_key = getenv('YOUR_API_KEY');

$translation = "";
$text_to_translate = "";
$target_language = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['testua'])) {
    $text_to_translate = $_POST['testua'];
    $target_language = $_POST['hizkuntza'];

    // Si la variable de entorno no está configurada, mostramos un error amigable
    if (!$api_key) {
        $translation = "Error: La variable de entorno YOUR_API_KEY no está configurada.";
    } else {
        // Configuración de la petición a OpenAI
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        $data = [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                [
                    'role' => 'system', 
                    'content' => "Eres un traductor profesional. Traduce el texto al idioma: $target_language."
                ],
                [
                    'role' => 'user', 
                    'content' => $text_to_translate
                ]
            ],
            'temperature' => 0.3
        ];

        $payload = json_encode($data);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Opcional: Descomenta las líneas de abajo si sigues teniendo problemas de SSL en XAMPP
        // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        curl_close($ch);

        $response_data = json_decode($response, true);
        
        // Manejo de errores de la API
        if (isset($response_data['choices'][0]['message']['content'])) {
            $translation = $response_data['choices'][0]['message']['content'];
        } else {
            $error_msg = $response_data['error']['message'] ?? "Error desconocido en la API.";
            $translation = "Error en la traducción: " . $error_msg;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="eu">
<head>
    <meta charset="UTF-8">
    <title>Testuen itzultzailea</title>
    <style>
        table { border-collapse: collapse; border: 1px solid black; }
        td { border: 1px solid black; padding: 10px; }
        .result { margin-top: 20px; font-weight: bold; color: blue; }
        .error { color: red; }
    </style>
</head>
<body>

    <h1>Testuen itzultzailea</h1>

    <form method="POST" action="">
        <table>
            <tr>
                <td>Testua</td>
                <td><textarea name="testua" rows="3"><?= htmlspecialchars($text_to_translate) ?></textarea></td>
            </tr>
            <tr>
                <td><input type="radio" name="hizkuntza" value="Euskera" checked></td>
                <td>Euskera</td>
            </tr>
            <tr>
                <td><input type="radio" name="hizkuntza" value="Castellano"></td>
                <td>Castellano</td>
            </tr>
            <tr>
                <td><input type="radio" name="hizkuntza" value="Inglés"></td>
                <td>Inglés</td>
            </tr>
            <tr>
                <td></td>
                <td><input type="submit" value="Itzuli"></td>
            </tr>
        </table>
    </form>

    <?php if ($translation): ?>
        <div class="result">
            <h3>Emaitza:</h3>
            <p class="<?= strpos($translation, 'Error') === 0 ? 'error' : '' ?>">
                <?= nl2br(htmlspecialchars($translation)) ?>
            </p>
        </div>
    <?php endif; ?>

</body>
</html>