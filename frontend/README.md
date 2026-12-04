# Прототип каталога ароматов

Vue 3, Vite, JavaScript и CSS. Каталог и 12 детальных страниц используют статические JSON из `../data/`. У всех 12 ароматов есть рассчитанный ответ рекомендаций. По умолчанию интерфейс читает его из статического JSON.

## Запуск

В обычной локальной файловой системе или WSL с Node.js 20.19+ либо 22.12+ выполните из корня проекта:

```sh
cd frontend
npm ci
npm run dev
```

Vite выведет локальный URL. Для проверки готовой сборки выполните `npm run build` и `npm run preview`. Результат сборки находится в `frontend/dist/`. Относительные пути и hash-маршруты позволяют обслуживать эту директорию по вложенному адресу. При запуске и сборке Vite копирует данные из `../data/`.

При запуске Windows Node для проекта на UNC-пути WSL сначала перенесите исходники и соседний каталог данных в локальную папку Windows. Из корня проекта в PowerShell:

```powershell
$demoSource = (Get-Location).Path
$demoWork = Join-Path $env:TEMP ('fragrance-preview-' + [guid]::NewGuid().ToString('N'))
$demoFrontend = Join-Path $demoWork 'frontend'
New-Item -ItemType Directory -Path $demoFrontend -Force | Out-Null
Copy-Item -LiteralPath (Join-Path $demoSource 'data') -Destination $demoWork -Recurse
foreach ($name in 'index.html', 'package.json', 'package-lock.json', 'vite.config.js', 'src') {
    Copy-Item -LiteralPath (Join-Path $demoSource "frontend/$name") -Destination $demoFrontend -Recurse
}
Set-Location -LiteralPath $demoFrontend
npm.cmd ci
npm.cmd run dev
```

Для будущего REST API при сборке задаются `VITE_DATA_SOURCE=api` и `VITE_API_BASE_URL` (по умолчанию `/api`). Статический режим включён по умолчанию. Форматы ответов описаны в [api-contract.md](../api-contract.md).

## Проверка

Статическая сборка читает синтетический каталог и рассчитанные рекомендации из `dist/data/`. REST-режим использует те же данные через Laravel API.
