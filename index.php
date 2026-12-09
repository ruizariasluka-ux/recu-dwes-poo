<?php
class Pregunta
{
    protected $texto;
    protected $puntuacion;

    public function __construct($texto, $puntuacion)
    {
        $this->texto = $texto;
        $this->puntuacion = $puntuacion;
    }

    public function visualizarPregunta()
    {
        echo "<p>" . $this->texto . " (" . $this->puntuacion . " puntos)</p>";
    }

    public function getPuntuacion()
    {
        return $this->puntuacion;
    }
}

class TipoTest extends Pregunta
{
    private $incorrecta1;
    private $incorrecta2;
    private $incorrecta3;
    private $correcta;

    public function __construct($texto, $puntuacion, $incorrecta1, $incorrecta2, $incorrecta3, $correcta)
    {
        $this->texto = $texto;
        $this->puntuacion = $puntuacion;
        $this->incorrecta1 = $incorrecta1;
        $this->incorrecta2 = $incorrecta2;
        $this->incorrecta3 = $incorrecta3;
        $this->correcta = $correcta;
    }

    public function visualizarPregunta()
    {
        echo "<p>" . $this->texto . " (" . $this->puntuacion . " puntos)</p>";
        $respuestas = [$this->incorrecta1, $this->incorrecta2, $this->incorrecta3, $this->correcta];
        shuffle($respuestas);

        for ($i = 0; $i < count($respuestas); $i++) {
            echo $respuestas[$i] . "<br>";
        }
    }
}

class Desarrollo extends Pregunta
{
    private $maxCaracteres;

    public function __construct($texto, $puntuacion, $maxCaracteres)
    {
        $this->texto = $texto;
        $this->puntuacion = $puntuacion;
        $this->maxCaracteres = $maxCaracteres;
    }

    public function visualizarPregunta()
    {
        echo "<p>" . $this->texto . " (" . $this->puntuacion . " puntos)</p>";
        echo "Máximo de caracteres: " . $this->maxCaracteres . "<br>";
    }
}

class Examen
{
    private $nombre;
    private $apellidos;
    private $nota;
    private $preguntas;

    public function __construct($nombre, $apellidos, $preguntas)
    {
        $this->nombre = $nombre;
        $this->apellidos = $apellidos;
        $this->nota = 0;
        $this->preguntas = $preguntas;
    }

    public function visualizarPreguntas()
    {
        for ($i = 0; $i < count($this->preguntas); $i++) {
            $this->preguntas[$i]->visualizarPregunta();
            echo "<p>Nota obtenida: <input type='number' name='notas[]' min='0' max='" . $this->preguntas[$i]->getPuntuacion() . "' step='any' required></p>";
        }
    }

    public function calcularNota($notas)
    {
        $this->nota = 0;

        if (count($this->preguntas) == 0) {
            echo "Añade al menos una pregunta.";
            return;
        }

        for ($i = 0; $i < count($this->preguntas); $i++) {
            if (!isset($notas[$i]) || !is_numeric($notas[$i]) || $notas[$i] < 0 || $notas[$i] > $this->preguntas[$i]->getPuntuacion()) {
                echo "Introduce una nota válida para cada pregunta.";
                return;
            }
            $this->nota = $this->nota + $notas[$i];
        }

        echo "Nota del examen: " . $this->nota;
    }
}

session_start();

if (isset($_POST['crear'])) {
    $preguntas = [];

    if (isset($_POST['test_texto'])) {
        for ($i = 0; $i < count($_POST['test_texto']); $i++) {
            $preguntas[] = new TipoTest(
                htmlspecialchars($_POST['test_texto'][$i], ENT_QUOTES, 'UTF-8'),
                (float) $_POST['test_puntos'][$i],
                htmlspecialchars($_POST['incorrecta1'][$i], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($_POST['incorrecta2'][$i], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($_POST['incorrecta3'][$i], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($_POST['correcta'][$i], ENT_QUOTES, 'UTF-8')
            );
        }
    }

    if (isset($_POST['desarrollo_texto'])) {
        for ($i = 0; $i < count($_POST['desarrollo_texto']); $i++) {
            $preguntas[] = new Desarrollo(
                htmlspecialchars($_POST['desarrollo_texto'][$i], ENT_QUOTES, 'UTF-8'),
                (float) $_POST['desarrollo_puntos'][$i],
                (int) $_POST['caracteres'][$i]
            );
        }
    }

    $_SESSION['examen'] = new Examen($_POST['nombre'], $_POST['apellidos'], $preguntas);
}

$examen = null;
if (isset($_SESSION['examen'])) {
    $examen = $_SESSION['examen'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear examen</title>
</head>
<body>
    <h1>Crear examen</h1>

    <?php if (isset($_POST['calcular']) && $examen != null) { ?>
        <p><?php
            $notas = [];
            if (isset($_POST['notas'])) {
                $notas = $_POST['notas'];
            }
            $examen->calcularNota($notas);
        ?></p>
        <a href="index.php">Crear otro examen</a>
    <?php } elseif (isset($_POST['crear']) && $examen != null) { ?>
        <h2>Introducir notas</h2>
        <form method="post">
            <?php $examen->visualizarPreguntas(); ?>
            <button type="submit" name="calcular">Calcular nota</button>
        </form>
        <p><a href="index.php">Volver</a></p>
    <?php } else { ?>
        <form method="post">
            <p>Nombre: <input name="nombre" required></p>
            <p>Apellidos: <input name="apellidos" required></p>

            <h2>Preguntas tipo test</h2>
            <div id="preguntas-test">
                <fieldset>
                    <p>Pregunta: <input name="test_texto[]" required></p>
                    <p>Puntuación: <input type="number" name="test_puntos[]" min="0" step="any" required></p>
                    <p>Respuesta incorrecta 1: <input name="incorrecta1[]" required></p>
                    <p>Respuesta incorrecta 2: <input name="incorrecta2[]" required></p>
                    <p>Respuesta incorrecta 3: <input name="incorrecta3[]" required></p>
                    <p>Respuesta correcta: <input name="correcta[]" required></p>
                    <button type="button" onclick="this.parentElement.remove()">Quitar pregunta</button>
                </fieldset>
            </div>
            <p><button type="button" onclick="anadirPregunta('preguntas-test')">Añadir pregunta tipo test</button></p>

            <h2>Preguntas de desarrollo</h2>
            <div id="preguntas-desarrollo">
                <fieldset>
                    <p>Pregunta: <input name="desarrollo_texto[]" required></p>
                    <p>Puntuación: <input type="number" name="desarrollo_puntos[]" min="0" step="any" required></p>
                    <p>Máximo de caracteres: <input type="number" name="caracteres[]" min="1" required></p>
                    <button type="button" onclick="this.parentElement.remove()">Quitar pregunta</button>
                </fieldset>
            </div>
            <p><button type="button" onclick="anadirPregunta('preguntas-desarrollo')">Añadir pregunta de desarrollo</button></p>
            <button type="submit" name="crear">Crear examen</button>
        </form>
        <script>
            let modelos = {
                'preguntas-test': document.getElementById('preguntas-test').firstElementChild.cloneNode(true),
                'preguntas-desarrollo': document.getElementById('preguntas-desarrollo').firstElementChild.cloneNode(true)
            };

            function anadirPregunta(id) {
                let lista = document.getElementById(id);
                let pregunta = modelos[id].cloneNode(true);
                let campos = pregunta.getElementsByTagName('input');
                for (let i = 0; i < campos.length; i++) {
                    campos[i].value = '';
                }
                lista.appendChild(pregunta);
            }
        </script>
    <?php } ?>
</body>
</html>
