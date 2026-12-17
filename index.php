
<?php
$weather = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $city = trim($_POST['city'] ?? '');

    if ($city === '' || strlen($city) > 100) {
        $error = 'Please enter a valid city name.';
    } else {
        try {
            // Get city coordinates
            $geoUrl = 'https://geocoding-api.open-meteo.com/v1/search?' .
                http_build_query([
                    'name' => $city,
                    'count' => 1,
                    'language' => 'en',
                    'format' => 'json'
                ]);

            $geoResponse = file_get_contents($geoUrl);
            $geoData = json_decode($geoResponse, true);

            if (empty($geoData['results'][0])) {
                throw new Exception('City not found!');
            }

            $place = $geoData['results'][0];

            // Get current weather
            $url = 'https://api.open-meteo.com/v1/forecast?' .
                http_build_query([
                    'latitude' => $place['latitude'],
                    'longitude' => $place['longitude'],
                    'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m',
                    'timezone' => 'auto'
                ]);

            $response = file_get_contents($url);
            $data = json_decode($response, true);

            if (empty($data['current'])) {
                throw new Exception('Weather data unavailable.');
            }

            $weather = $data['current'];
            $weather['city'] = $place['name'];
            $weather['country'] = $place['country'] ?? '';

            $codes = [
                0 => 'Clear Sky',
                1 => 'Mainly Clear',
                2 => 'Partly Cloudy',
                3 => 'Overcast',
                45 => 'Fog',
                48 => 'Fog',
                51 => 'Drizzle',
                53 => 'Drizzle',
                55 => 'Drizzle',
                61 => 'Rain',
                63 => 'Rain',
                65 => 'Heavy Rain',
                71 => 'Snow',
                73 => 'Snow',
                75 => 'Heavy Snow',
                80 => 'Rain Showers',
                81 => 'Rain Showers',
                82 => 'Heavy Rain Showers',
                95 => 'Thunderstorm',
                96 => 'Thunderstorm',
                99 => 'Thunderstorm'
            ];

            $weather['description'] =
                $codes[$weather['weather_code']] ?? 'Unknown';

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PHP Weather App</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    padding: 20px;
}

.container {
    width: 100%;
    max-width: 450px;
    background: white;
    padding: 35px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,.2);
}

h1 {
    color: #1e3a8a;
    margin-bottom: 10px;
}

p {
    color: #64748b;
}

form {
    display: flex;
    gap: 8px;
    margin: 25px 0;
}

input {
    flex: 1;
    min-width: 0;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
}

button {
    padding: 12px 18px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.weather {
    background: #eff6ff;
    padding: 20px;
    border-radius: 15px;
}

.temperature {
    font-size: 55px;
    font-weight: bold;
    color: #2563eb;
}

.details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-top: 20px;
}

.details div {
    background: white;
    padding: 12px;
    border-radius: 10px;
}

.error {
    color: #dc2626;
    background: #fee2e2;
    padding: 12px;
    border-radius: 8px;
}
</style>
</head>

<body>

<div class="container">

    <h1>🌤 Weather App</h1>
    <p>Check current weather of any city</p>

    <form method="POST">
        <input
            type="text"
            name="city"
            placeholder="Enter city name"
            value="<?= htmlspecialchars($_POST['city'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >
        <button type="submit">Search</button>
    </form>

    <?php if ($error): ?>

        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if ($weather): ?>

        <div class="weather">

            <h2>
                <?= htmlspecialchars($weather['city'] . ', ' . $weather['country'], ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <div class="temperature">
                <?= round($weather['temperature_2m']) ?>°C
            </div>

            <h3>
                <?= htmlspecialchars($weather['description'], ENT_QUOTES, 'UTF-8') ?>
            </h3>

            <div class="details">

                <div>
                    <p>Feels Like</p>
                    <strong>
                        <?= round($weather['apparent_temperature']) ?>°C
                    </strong>
                </div>

                <div>
                    <p>Humidity</p>
                    <strong>
                        <?= $weather['relative_humidity_2m'] ?>%
                    </strong>
                </div>

                <div>
                    <p>Wind Speed</p>
                    <strong>
                        <?= $weather['wind_speed_10m'] ?> km/h
                    </strong>
                </div>

                <div>
                    <p>Weather Code</p>
                    <strong>
                        <?= $weather['weather_code'] ?>
                    </strong>
                </div>

            </div>

            <p>
                Updated: <?= htmlspecialchars($weather['time'], ENT_QUOTES, 'UTF-8') ?>
            </p>

        </div>

    <?php endif; ?>

    <p>Powered by Open-Meteo API</p>

</div>

</body>
</html>
