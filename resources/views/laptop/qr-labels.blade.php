<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak QR Laptop</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            color: #172033;
            font-family: Arial, sans-serif;
            margin: 24px;
        }

        .toolbar {
            align-items: center;
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .toolbar a,
        .toolbar button {
            background: #1d4ed8;
            border: 0;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            font-size: 14px;
            padding: 10px 14px;
            text-decoration: none;
        }

        .toolbar a {
            background: #475569;
        }

        .labels {
            display: grid;
            gap: 8mm;
            grid-template-columns: repeat(2, 82mm);
        }

        .label-card {
            align-items: center;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            display: flex;
            gap: 12px;
            height: 45mm;
            overflow: hidden;
            padding: 8px;
            break-inside: avoid;
        }

        .qr-code {
            flex: 0 0 34mm;
            height: 34mm;
            width: 34mm;
        }

        .qr-code img,
        .qr-code canvas {
            height: 100%;
            width: 100%;
        }

        .label-details {
            min-width: 0;
        }

        .label-name {
            font-size: 13px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .label-code {
            font-size: 12px;
            margin-top: 6px;
        }

        .message {
            margin-bottom: 16px;
        }

        @page {
            margin: 10mm;
            size: A4;
        }

        @media print {
            body {
                margin: 0;
            }

            .no-print {
                display: none !important;
            }

            .labels {
                gap: 5mm;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('laptop.index') }}">Kembali</a>
        <button id="print-labels" type="button" {{ $laptops->isEmpty() ? 'disabled' : '' }}>Cetak Semua QR</button>
    </div>

    <p id="qr-message" class="message no-print" role="status">
        QR dibuat di browser. Pastikan koneksi internet tersedia untuk memuat generator QR.
    </p>

    @if ($laptops->isEmpty())
        <p>Belum ada data laptop untuk dicetak.</p>
    @else
        <main class="labels">
            @foreach ($laptops as $laptop)
                <article class="label-card">
                    <div class="qr-code" data-code="{{ $laptop->asset_code }}"></div>
                    <div class="label-details">
                        <div class="label-name">{{ $laptop->name }}</div>
                        <div class="label-code">{{ $laptop->asset_code }}</div>
                    </div>
                </article>
            @endforeach
        </main>
    @endif

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        const qrMessage = document.getElementById('qr-message');
        const printButton = document.getElementById('print-labels');

        if (typeof QRCode === 'undefined') {
            qrMessage.textContent = 'Generator QR gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';

            if (printButton) {
                printButton.disabled = true;
            }
        } else {
            document.querySelectorAll('.qr-code').forEach(function (element) {
                new QRCode(element, {
                    text: 'LAPTOP|' + element.dataset.code,
                    width: 160,
                    height: 160,
                    correctLevel: QRCode.CorrectLevel.M,
                });
            });

            qrMessage.hidden = true;
            printButton?.addEventListener('click', function () {
                window.print();
            });
        }
    </script>
</body>
</html>
