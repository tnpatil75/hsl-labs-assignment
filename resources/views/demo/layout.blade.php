{{-- resources/views/demo/layout.blade.php --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title','Demo')</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900">
  <header class="bg-white shadow-sm py-3 mb-6">
    <div class="max-w-7xl mx-auto px-6 flex items-center justify-between">
      <h1 class="text-lg font-semibold text-gray-700">HSL Labs Provider Dashboard</h1>

      @auth
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button
            type="submit"
            class="text-sm px-3 py-1.5 bg-gray-800 text-white rounded hover:bg-gray-900 focus:ring"
          >
            Logout
          </button>
        </form>
      @endauth
    </div>
  </header>

  <div class="max-w-7xl mx-auto p-6 space-y-6">
    @if (session('status'))
      <div class="rounded-md bg-green-100 border border-green-200 text-green-800 px-4 py-3">
        {{ session('status') }}
      </div>
    @endif

    @yield('content')
  </div>
</body>
</html>
