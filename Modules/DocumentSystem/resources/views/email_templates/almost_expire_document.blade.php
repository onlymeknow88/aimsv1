<!DOCTYPE html>
<html>
  <head>
    <title>Document</title>
    <style>
        table,
        td,
        div,
        h1,
        p {
            font-family: Arial, sans-serif;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            text-align: left;
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8fafc;
            color: #000;
        }
        body {
            padding: 20px 100px;
            margin: 0;
            word-spacing: normal;
            background-color: #efefef;
        }
        .table-document thead tr th,
        .table-document tbody tr td {
            padding-left: 30px;
            color: #000;
        }
        @media screen and (max-width: 576px) {
            body {
                padding: 20px !important;
            }
            .table-document thead tr th,
            .table-document tbody tr td {
                padding-left: 10px !important;
            }
        }
    </style>
  </head>
  <body>
    <table role="presentation">
        <tr>
            <td style="padding:40px 30px 30px 30px;text-align:center;font-size:24px;font-weight:bold;">
                <a href="{{ url('/') }}" style="text-decoration:none;">
                    <img
                        src="{{ asset('images/aims/aims-diagram-full-transparent.png') }}" width="120" alt="Logo"
                        style="width:120px;max-width:80%;height:auto;border:none;text-decoration:none;color:#ffffff;">
                    <h3
                        style="margin-top:8px;margin-bottom:0px;font-size:20px;font-weight:bold;color: #000;text-align:center;">
                        DemoMining Integrated Management System AIMS v1.0</h3>
                </a>
            </td>
        </tr>
    </table>
    <table role="presentation" style="background: #fff; border: none;">
        <tr style="border:none;">
            <td style="padding:20px 15px 15px 15px;text-align:center;font-size:24px;font-weight:bold;border:none;">
                <h3
                    style="margin-top:0;margin-bottom:0;font-size:18px;line-height:34px;font-weight:bold;letter-spacing:-0.02em;">
                    Dokumen akan kedaluwarsa dalam {{ $day ?? '-' }}</h3>
            </td>
        </tr>
        <tr style="border:none;">
            <td style="padding:10px;text-align:left;font-size:14px;font-weight:bold;border:none;">
                <p style="padding:0;margin:0;">Daftar dokumen yang akan kedaluwarsa:</p>
            </td>
        </tr>
    </table>
    <table style="background: #fff;" class="table-document">
      <thead>
        <tr>
          <th>No</th>
          <th>Nomor Dokumen</th>
          <th>Judul Dokumen</th>
        </tr>
      </thead>
      <tbody>
        @foreach($documents as $key => $document)
        <tr>
          <td>{{ $key + 1 }}</td>
          <td>{{ $document['document_number'] }}</td>
          <td>{{ $document['title'] }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    <table role="presentation">
        <tr>
            <td
                style="padding:30px;text-align:center;font-size:16px;background-color:#222;color:#cccccc;">
                <p style="margin:0;font-size:14px;line-height:20px;">&reg; {{ date('Y') }}
                    <a style="color: #fff;text-decoration: underline;" href="{{ url('/') }}">DemoMining Integrated Management System AIMS v1.0</a></p>
            </td>
        </tr>
    </table>
  </body>
</html>
