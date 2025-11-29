<?php

$webhook = 'вебхук';
$maxCompanies = 10000;
$batchSize = 50;

function getCompanies($webhook, $maxCompanies = 10000, $batchSize = 50) {
    $allCompanies = [];
    $start = 0;
    
    do {
        $result = requestToBitrix($webhook, 'crm.company.list', [
            'select' => ['*', 'UF_*'],
            'start' => $start,
            'order' => ['ID' => 'ASC']
        ], $batchSize);
        
        if (empty($result)) {
            break;
        }
        
        $allCompanies = array_merge($allCompanies, $result);
        $start += $batchSize;
        
        usleep(500000); // Пауза, чтобы не перенагрузить 
        echo "Получено: " . count($allCompanies) . " компаний\n";
        
    } while (count($result) === $batchSize && count($allCompanies) < $maxCompanies);
    
    return array_slice($allCompanies, 0, $maxCompanies);
}

function requestToBitrix ($webhook, $method, $params = [], $batchSize = 50) {
    $queryUrl = $webhook . '/' . $method . '.json';
    $queryData = http_build_query($params);
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_POST => 1,
        CURLOPT_HEADER => 0,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_URL => $queryUrl,
        CURLOPT_POSTFIELDS => $queryData,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $result = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    if ($httpCode !== 200) {
        throw new Exception("HTTP Error: " . $httpCode);
    }
    
    $response = json_decode($result, true);
    
    if (isset($response['error'])) {
        throw new Exception('Bitrix24 API Error: ' . $response['error_description']);
    }
    
    return $response['result'] ?? [];
}

try {
    $companies = getCompanies($webhook, $maxCompanies, $batchSize);
    echo "Успешно получено " . count($companies) . " компаний\n";
    file_put_contents('companies.json', json_encode($companies, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo "Данные сохранены в companies.json\n";
    
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage() . "\n";
}

?>
