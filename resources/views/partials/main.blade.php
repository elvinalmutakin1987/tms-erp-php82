<!doctype html>
{{-- <html lang="en" data-bs-theme="semi-dark"> --}}

 <script>
    (function () {
        // Baca tema tersimpan; kalau belum ada pakai default 'semi-dark'
        var savedTheme = localStorage.getItem("theme") || "semi-dark";
        document.documentElement.setAttribute("data-bs-theme", savedTheme);
    })();
</script>

@include('partials.head')

<body>
    @include('partials.wrapper')

    @include('partials.switcher-wrapper')

    @include('partials.js')
</body>

</html>
