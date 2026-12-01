<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $laporan->kode_laporan }} - {{ $laporan->judul }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: {{ $konfig['margin_top'] }} {{ $konfig['margin_right'] }} {{ $konfig['margin_bottom'] }} {{ $konfig['margin_left'] }};
        }
        body {
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: {{ $konfig['font_size'] }};
            line-height: 1.5;
            color: #0F172A;
            margin: 0;
        }
        .kop {
            text-align: center;
            padding-bottom: 8px;
            border-bottom: 3px solid #1B4F72;
            margin-bottom: 2px;
        }
        .kop-subline {
            border-top: 1px solid #1B4F72;
            margin-bottom: 18px;
        }
        .kop-kementerian {
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 0;
        }
        .kop-instansi {
            font-size: 13pt;
            font-weight: bold;
            color: #1B4F72;
            margin: 2px 0;
        }
        .kop-alamat {
            font-size: 8.5pt;
            color: #334155;
            margin: 0;
        }
        h1.doc-title {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 14px 0 4px 0;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 10.5pt;
            margin: 0 0 16px 0;
            color: #334155;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 10pt;
        }
        .meta-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .meta-label {
            width: 30%;
            font-weight: bold;
            color: #334155;
        }
        .meta-colon {
            width: 3%;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            font-size: 9.5pt;
        }
        .sign-table td {
            width: 50%;
            vertical-align: top;
            padding: 10px 12px;
            border: 1px solid #CBD5E1;
        }
        .sign-role {
            font-weight: bold;
            color: #1B4F72;
            margin-bottom: 4px;
        }
        .sign-status {
            font-size: 8.5pt;
            color: #334155;
            min-height: 36px;
            margin: 6px 0;
        }
        .sign-name {
            font-weight: bold;
            border-top: 1px solid #64748B;
            padding-top: 4px;
            margin-top: 8px;
        }
        .sign-nip {
            font-size: 8.5pt;
            color: #475569;
        }
        .verify-box {
            margin-top: 18px;
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            padding: 8px 10px;
            font-size: 8.5pt;
        }
        .verify-table {
            width: 100%;
            border-collapse: collapse;
        }
        .page-break {
            page-break-before: always;
        }
        h2.bab {
            font-size: 11.5pt;
            font-weight: bold;
            color: #1B4F72;
            margin: 14px 0 6px 0;
            text-transform: uppercase;
        }
        .isi-paragraf {
            text-align: justify;
            margin: 0 0 10px 0;
            white-space: pre-line;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 16px 0;
            font-size: 9pt;
        }
        .data-table th {
            background-color: #F1F5F9;
            border: 1px solid #94A3B8;
            padding: 6px 7px;
            text-align: left;
            font-weight: bold;
        }
        .data-table td {
            border: 1px solid #CBD5E1;
            padding: 5px 7px;
            vertical-align: top;
        }
        .draft-watermark {
            text-align: center;
            padding: 5px 8px;
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
            font-size: 9pt;
            margin-bottom: 12px;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }
    </style>
</head>
<body>
    @include('pdf.lembar-pengesahan')

    <div class="page-break"></div>
    @include('pdf.laporan')

    <div class="page-break"></div>
    @include('pdf.lampiran')
</body>
</html>
