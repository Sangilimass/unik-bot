<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Initialize logger
$logger = new Monolog\Logger('admin');
$logger->pushHandler(new Monolog\Handler\StreamHandler(__DIR__ . '/../logs/admin.log', Monolog\Logger::INFO));

// Handle retry failed products action
if (isset($_POST['retry_failed'])) {
    $failedProducts = Product::findByStatus('failed');
    $retryCount = 0;
    
    foreach ($failedProducts as $product) {
        $product->status = 'queued';
        $product->save();
        $retryCount++;
    }
    
    $message = "Requeued {$retryCount} failed products for sending";
    $logger->info($message);
}

// Get product statistics
$totalProducts = Product::count();
$sentProducts = Product::countByStatus('sent');
$queuedProducts = Product::countByStatus('queued');
$failedProducts = Product::countByStatus('failed');

// Get recent products
$recentProducts = Product::getLatest(20);

// Get health metrics
$lastProcessed = Product::getLatest(1);
$lastProcessedTime = $lastProcessed ? $lastProcessed[0]->created_at : null;

$lastSent = Product::getLatestSent(1);
$lastSentTime = $lastSent ? $lastSent[0]->sent_at : null;

// Check for stale data
$staleData = false;
$highFailureRate = false;

if ($lastProcessedTime) {
    $lastProcessedDateTime = new DateTime($lastProcessedTime);
    $now = new DateTime();
    $diff = $now->diff($lastProcessedDateTime);
    
    // If no new data in last 24 hours
    if ($diff->days >= 1) {
        $staleData = true;
    }
}

// Check for high failure rate
if ($totalProducts > 0) {
    $failureRate = ($failedProducts / $totalProducts) * 100;
    if ($failureRate > 20) { // More than 20% failure rate
        $highFailureRate = true;
    }
}

// Render HTML
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amazon Telegram Bot - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .alert-warning { background-color: #fff3cd; }
        .alert-danger { background-color: #f8d7da; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h1>Amazon Telegram Bot - Admin Dashboard</h1>
        
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary mb-3">
                    <div class="card-header">Total Products</div>
                    <div class="card-body">
                        <h5 class="card-title"><?= $totalProducts ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success mb-3">
                    <div class="card-header">Sent</div>
                    <div class="card-body">
                        <h5 class="card-title"><?= $sentProducts ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning mb-3">
                    <div class="card-header">Queued</div>
                    <div class="card-body">
                        <h5 class="card-title"><?= $queuedProducts ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-danger mb-3">
                    <div class="card-header">Failed</div>
                    <div class="card-body">
                        <h5 class="card-title"><?= $failedProducts ?></h5>
                        <?php if ($failedProducts > 0): ?>
                            <form method="post">
                                <button type="submit" name="retry_failed" class="btn btn-sm btn-light mt-2">Retry Failed</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($staleData || $highFailureRate): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning text-white">Health Warnings</div>
                    <div class="card-body">
                        <ul class="list-group">
                            <?php if ($staleData): ?>
                                <li class="list-group-item list-group-item-warning">No new data in the last 24 hours. Check Apify scraper.</li>
                            <?php endif; ?>
                            <?php if ($highFailureRate): ?>
                                <li class="list-group-item list-group-item-danger">High failure rate (>20%). Check Telegram API and network connectivity.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">Recent Products</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ASIN</th>
                                        <th>Title</th>
                                        <th>Original Price</th>
                                        <th>Discount Price</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Sent</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentProducts as $product): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($product->asin) ?></td>
                                        <td><?= htmlspecialchars($product->title) ?></td>
                                        <td><?= htmlspecialchars($product->price_original) ?></td>
                                        <td><?= htmlspecialchars($product->price_discount) ?></td>
                                        <td>
                                            <span class="badge <?= $product->status === 'sent' ? 'bg-success' : ($product->status === 'queued' ? 'bg-warning' : 'bg-danger') ?>">
                                                <?= htmlspecialchars($product->status) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($product->created_at) ?></td>
                                        <td><?= $product->sent_at ? htmlspecialchars($product->sent_at) : '-' ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>