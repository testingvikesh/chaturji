<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payment students - Gses Chaturji</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; color: #0f172a; background: #f8fafc; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 18px; background: #1a367c; color: #fff; }
        .toolbar button { background: #d4af37; color: #1a367c; border: 0; border-radius: 10px; padding: 10px 16px; font-weight: 800; cursor: pointer; }
        .sheet { max-width: 1100px; margin: 18px auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(26, 54, 124, 0.12); }
        .head { padding: 18px 20px; background: linear-gradient(90deg, #1a367c, #2a4a9a); color: #fff; }
        .head h1 { margin: 0; font-size: 22px; }
        .head p { margin: 6px 0 0; color: #f6e7b2; }
        .pills { display: flex; gap: 10px; padding: 14px 20px; background: #fff8e6; }
        .pills div { background: #fff; border-radius: 12px; padding: 8px 12px; min-width: 120px; }
        .pills strong { display: block; color: #1a367c; }
        .pills span { font-size: 12px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0d1f4a; color: #d4af37; text-align: left; font-size: 12px; padding: 8px; }
        td { padding: 8px; font-size: 12px; border-bottom: 1px solid #e2e8f0; }
        tr:nth-child(even) td { background: #f4f7fb; }
        .ok { background: #dcfce7; color: #166534; font-weight: 700; border-radius: 999px; padding: 2px 8px; }
        .wait { background: #ffedd5; color: #9a3412; font-weight: 700; border-radius: 999px; padding: 2px 8px; }
        .bad { background: #fee2e2; color: #991b1b; font-weight: 700; border-radius: 999px; padding: 2px 8px; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; box-shadow: none; border-radius: 0; max-width: none; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr:nth-child(even) td, .ok, .wait, .bad, .head, .pills { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>Payment students · save this page as PDF</div>
        <button type="button" onclick="window.print()">Save PDF</button>
    </div>
    <div class="sheet">
        <div class="head">
            <h1>Gses Chaturji — Payment students</h1>
            <p>{{ now()->format('d M Y, h:i A') }}</p>
        </div>
        <div class="pills">
            <div><strong>{{ $summary['count'] }}</strong><span>Rows</span></div>
            <div><strong>{{ $summary['paid'] }}</strong><span>Paid</span></div>
            <div><strong>₹{{ number_format((float) $summary['amount'], 2) }}</strong><span>Paid amount</span></div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Student</th>
                    <th>Mobile</th>
                    <th>Password</th>
                    <th>Email</th>
                    <th>Standard</th>
                    <th>Medium</th>
                    <th>City</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Order</th>
                    <th>Paid at</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->mobile }}</td>
                        <td>{{ $student->visiblePassword() ?: '—' }}</td>
                        <td>{{ $student->email }}</td>
                        <td>{{ $standards[$student->standard] ?? $student->standardName() }}</td>
                        <td>{{ ucfirst($student->medium) }}</td>
                        <td>{{ $student->city ?: '—' }}</td>
                        <td>₹{{ number_format((float) $student->amount, 2) }}</td>
                        <td>
                            <span class="{{ $student->status === 'success' ? 'ok' : ($student->status === 'pending' || $student->status === 'review' ? 'wait' : 'bad') }}">
                                {{ ucfirst($student->status) }}
                            </span>
                        </td>
                        <td>{{ $student->order_id }}</td>
                        <td>{{ optional($student->paid_at)->format('d M Y, h:i A') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="12">No payment students for this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
