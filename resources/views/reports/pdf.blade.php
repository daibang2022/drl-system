<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Báo cáo rèn luyện</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        h1 {
            text-align: center;
            font-size: 18px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }
    </style>
</head>

<body>
    <h1>BÁO CÁO ĐIỂM RÈN LUYỆN</h1>
    <p><strong>Năm học:</strong> {{ $year }}</p>
    <p><strong>Học kỳ:</strong> {{ $semester }}</p>

    <table>
        <thead>
            <tr>
                <th class="text-center">STT</th>
                <th>Đơn vị</th>
                <th class="text-center">Tổng số đoàn viên</th>
                <th class="text-center">Điểm TB</th>
                <th class="text-center">Số phiếu chưa nộp</th>
                <th class="text-center">Tỷ lệ hoàn thành</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row->unit_name }}</td>
                    <td class="text-center">{{ $row->total_members }}</td>
                    <td class="text-center">{{ number_format($row->avg_score, 1) }}</td>
                    <td class="text-center">{{ $row->pending_count }}</td>
                    <td class="text-center">{{ $row->completion_rate }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>