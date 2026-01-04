<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcana POS System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 font-sans">

    <nav class="bg-blue-600 p-4 text-white shadow">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Arcana POS</h1>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <div class="font-bold">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-blue-200 uppercase tracking-wide">{{ Auth::user()->role }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded text-sm">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6">
        @if(session('success')) <div class="bg-green-100 text-green-700 p-4 rounded mb-4">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="bg-red-100 text-red-700 p-4 rounded mb-4">{{ session('error') }}</div> @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <div class="bg-white p-6 rounded shadow {{ Auth::user()->role !== 'admin' ? 'md:col-span-3' : '' }}">
                <h2 class="text-xl font-bold mb-4 text-gray-700">🛒 New Transaction</h2>
                <p class="text-sm text-gray-500 mb-4">Cashier: {{ Auth::user()->name }}</p>
                
                <form action="{{ route('transaction.web') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-gray-600 mb-2">Select Product</label>
                        <select name="product_id" class="w-full border p-2 rounded">
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">
                                    {{ $product->name }} (Rp {{ number_format($product->price) }})
                                    - Stock: {{ $product->current_stock }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-600 mb-2">Quantity</label>
                        <input type="number" name="qty" class="w-full border p-2 rounded" min="1" value="1">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded hover:bg-blue-700 transition">
                        Process Payment
                    </button>
                </form>
            </div>

            @if(Auth::user()->role === 'admin')
                
                <div class="bg-white p-6 rounded shadow md:col-span-2">
                    <h2 class="text-xl font-bold mb-4 text-gray-700">📦 Inventory Status (Admin View)</h2>
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-200">
                                <th class="p-2 border">Product</th>
                                <th class="p-2 border">SKU</th>
                                <th class="p-2 border">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $product)
                            <tr class="hover:bg-gray-50">
                                <td class="p-2 border">{{ $product->name }}</td>
                                <td class="p-2 border">{{ $product->sku }}</td>
                                <td class="p-2 border font-bold {{ $product->current_stock < 5 ? 'text-red-500' : 'text-green-600' }}">
                                    {{ $product->current_stock }} Units
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="bg-white p-6 rounded shadow mt-6 md:col-span-3">
                    <h2 class="text-xl font-bold mb-4 text-gray-700">🛡️ Security Audit Logs</h2>
                    <div class="overflow-y-auto max-h-64 border rounded">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-100 sticky top-0">
                                <tr>
                                    <th class="p-2 border">Time</th>
                                    <th class="p-2 border">User ID</th>
                                    <th class="p-2 border">Action</th>
                                    <th class="p-2 border">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                <tr class="border-b">
                                    <td class="p-2 text-gray-500">{{ $log->created_at->diffForHumans() }}</td>
                                    <td class="p-2 font-mono">{{ $log->user_id }}</td>
                                    <td class="p-2 font-bold 
                                        {{ $log->action == 'UPDATE PRICE' ? 'text-orange-500' : 'text-blue-600' }}">
                                        {{ $log->action }}
                                    </td>
                                    <td class="p-2">{{ $log->description }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="md:col-span-3 mt-6 bg-white p-6 rounded shadow border-t-4 border-blue-500">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold text-gray-700">📊 Financial Analytics (Restricted)</h2>
                        <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">ADMIN ONLY</span>
                    </div>
                    <div class="h-64">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <script>
                    const ctx = document.getElementById('salesChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: @json($dates),
                            datasets: [{
                                label: 'Revenue (Rp)',
                                data: @json($revenues),
                                backgroundColor: 'rgba(37, 99, 235, 0.6)',
                                borderColor: 'rgba(37, 99, 235, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: { maintainAspectRatio: false }
                    });
                </script>

            @else
                <div class="md:col-span-3 mt-4 text-center text-gray-400 text-sm">
                    <p>Logged in as Cashier Staff. Financial Reports are hidden.</p>
                </div>
            @endif

        </div>
    </div>
</body>
</html>