<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amazon Telegram Bot - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding-top: 20px; }
        .status-sent { color: green; }
        .status-queued { color: orange; }
        .status-failed { color: red; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Amazon Telegram Bot - Admin Dashboard</h1>
        
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Total Products</h5>
                        <p class="card-text fs-2">{{ $stats['total'] }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Sent</h5>
                        <p class="card-text fs-2 status-sent">{{ $stats['sent'] }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Queued</h5>
                        <p class="card-text fs-2 status-queued">{{ $stats['queued'] }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Failed</h5>
                        <p class="card-text fs-2 status-failed">{{ $stats['failed'] }}</p>
                    </div>
                </div>
            </div>
        </div>
        
        @if(session('success'))
            <div class="alert alert-success mt-4">
                {{ session('success') }}
            </div>
        @endif
        
        <div class="d-flex justify-content-between align-items-center mt-4">
            <h2>Recent Products (Last 100)</h2>
            
            <form action="{{ route('admin.retry-failed') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-warning">Retry Failed</button>
            </form>
        </div>
        
        <div class="table-responsive mt-3">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ASIN</th>
                        <th>Title</th>
                        <th>Original Price</th>
                        <th>Discount Price</th>
                        <th>Status</th>
                        <th>Sent At</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        <tr>
                            <td>{{ $product->id }}</td>
                            <td>{{ $product->asin }}</td>
                            <td>{{ Str::limit($product->title, 50) }}</td>
                            <td>{{ $product->currency }}{{ $product->price_original }}</td>
                            <td>{{ $product->currency }}{{ $product->price_discount }}</td>
                            <td>
                                <span class="status-{{ $product->status }}">
                                    {{ ucfirst($product->status) }}
                                </span>
                            </td>
                            <td>{{ $product->sent_at ? $product->sent_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                            <td>{{ $product->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>
                                <a href="{{ $product->affiliate_link }}" target="_blank" class="btn btn-sm btn-primary">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>