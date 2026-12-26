<script>
    (function () {
        var mode = localStorage.getItem('nbtech-theme') || 'system';
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        if (mode === 'dark' || (mode === 'system' && prefersDark)) {
            document.documentElement.classList.add('dark');
        }

        document.documentElement.classList.add('js');
    })();
</script>
