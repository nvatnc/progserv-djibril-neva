    <!-- Zone « Ajouter une photo » : affiche le nom de la photo choisie -->
    <script>
        document.querySelectorAll('.input-photo').forEach(function (champ) {
            champ.addEventListener('change', function () {
                if (champ.files.length > 0) {
                    let zone = document.querySelector('label[for="' + champ.id + '"] .zone-photo-info');
                    zone.textContent = '✓ ' + champ.files[0].name;
                }
            });
        });
    </script>
</body>

</html>
