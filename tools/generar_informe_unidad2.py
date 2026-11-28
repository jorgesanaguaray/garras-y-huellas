"""Genera el informe Word de Unidad 2 con resultados y evidencias verificables.

Ejecutar con el Python del runtime de documentos de Codex después de generar
docs/unidad2/resultados_pruebas.json y las seis capturas del flujo comercial.
La revisión visual del DOCX renderizado completa la comprobación de la entrega.
"""

from datetime import datetime
from decimal import Decimal, InvalidOperation
from pathlib import Path
import json
import re
import unicodedata

from docx import Document
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor
from PIL import Image


ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "docs" / "unidad2" / "contenido_informe.json"
RESULTS = ROOT / "docs" / "unidad2" / "resultados_pruebas.json"
EVIDENCE = ROOT / "docs" / "unidad2" / "evidencias"
OUTPUT = ROOT / "output" / "unidad2" / "Informe_Unidad2_Garras_y_Huellas.docx"
TEXT_OUTPUT = ROOT / "tmp" / "unidad2" / "informe_texto.txt"
FIGURES = (
    "01_catalogo.jpg",
    "02_carrito.jpg",
    "03_actualizacion.jpg",
    "04_eliminacion.jpg",
    "05_validacion.jpg",
    "06_pedido.jpg",
)
REQUIRED_CASES = ("RF01", "P01", "P02", "P03", "P04", "P05", "P06", "T07", "T08", "T09", "T10", "T11")
DARK_BLUE = "203B55"
LIGHT_BLUE = "F2F6FA"
BORDER = "D9D9D9"
TABLE_WIDTH = 17.0


def load_inputs():
    """Rechaza una generación incompleta antes de crear archivos de salida."""
    required = (SOURCE, RESULTS, EVIDENCE / "flujo_compra.png") + tuple(EVIDENCE / name for name in FIGURES)
    missing = [str(path.relative_to(ROOT)) for path in required if not path.is_file()]
    if missing:
        raise ValueError("Faltan las siguientes entradas del informe\n" + "\n".join(missing))
    content = json.loads(SOURCE.read_text(encoding="utf-8"))
    results = json.loads(RESULTS.read_text(encoding="utf-8"))
    sections = {section["numero"]: section for section in content["secciones"]}
    if set(sections) != set(range(1, 13)):
        raise ValueError("El contenido debe conservar las doce secciones de la plantilla.")
    tests = {case["id"]: case for case in results["pruebas"]}
    missing_cases = [case for case in REQUIRED_CASES if case not in tests]
    if missing_cases:
        raise ValueError("Faltan resultados de pruebas " + ", ".join(missing_cases))
    for code, case in tests.items():
        if case.get("estado") not in ("Cumple", "No cumple") or not case.get("resultado"):
            raise ValueError("Resultado incompleto para " + code)
        if "RESULTADO_PENDIENTE" in json.dumps(case, ensure_ascii=False):
            raise ValueError("La prueba " + code + " conserva un resultado pendiente.")
    metrics = results.get("metricas")
    if not isinstance(metrics, dict) or not all(key in metrics for key in (
        "pedidos", "importe_simulado_usd", "ticket_promedio_usd"
    )):
        raise ValueError("Se requieren las métricas reales de pedidos e importes de la prueba.")
    if not isinstance(metrics["pedidos"], int) or metrics["pedidos"] < 0:
        raise ValueError("El número de pedidos registrado es inválido.")
    try:
        for key in ("importe_simulado_usd", "ticket_promedio_usd"):
            value = Decimal(str(metrics[key]))
            if not value.is_finite() or value < 0:
                raise ValueError("La métrica " + key + " es inválida.")
    except InvalidOperation as error:
        raise ValueError("Las métricas monetarias deben ser números decimales.") from error
    if results.get("total") != len(tests):
        raise ValueError("El total declarado de pruebas no coincide con los resultados.")
    if results.get("correctas") != sum(case["estado"] == "Cumple" for case in tests.values()):
        raise ValueError("El total de pruebas correctas no coincide con los estados.")
    datetime.fromisoformat(results["fecha"].replace("Z", "+00:00"))
    for filename in FIGURES:
        with Image.open(EVIDENCE / filename) as image:
            image.verify()
    return content, sections, results, tests, metrics


def plain_title(value):
    """Conserva numeración y palabras con títulos sin puntuación decorativa."""
    return re.sub(r"[^\w\s]", "", value, flags=re.UNICODE)


def currency(value):
    return "USD " + format(Decimal(str(value)), ".2f").replace(".", ",")


def result_amount(case, default):
    match = re.search(r"Total USD\s*(\d+[.]\d{2})", case["resultado"])
    return match.group(1) if match else default


def set_font(run, size, bold=False, color="000000"):
    run.font.name = "Arial"
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.color.rgb = RGBColor.from_string(color)
    fonts = run._element.get_or_add_rPr().rFonts
    fonts.set(qn("w:ascii"), "Arial")
    fonts.set(qn("w:hAnsi"), "Arial")
    set_language(run._element.get_or_add_rPr())


def set_language(properties):
    language = properties.find(qn("w:lang"))
    if language is None:
        language = OxmlElement("w:lang")
        properties.append(language)
    language.set(qn("w:val"), "es-EC")


def remove_paragraph_border(properties):
    border = properties.find(qn("w:pBdr"))
    if border is not None:
        properties.remove(border)


def shade(cell, fill):
    properties = cell._tc.get_or_add_tcPr()
    element = OxmlElement("w:shd")
    element.set(qn("w:fill"), fill)
    properties.append(element)


class Report:
    def __init__(self):
        self.doc = Document()
        self.text = []
        self.table_number = 0
        self.page_count = 1
        section = self.doc.sections[0]
        section.page_width = Cm(21)
        section.page_height = Cm(29.7)
        section.top_margin = section.bottom_margin = Cm(2)
        section.left_margin = section.right_margin = Cm(2)
        section.header_distance = section.footer_distance = Cm(0.8)
        for name in ("Normal", "Title", "Subtitle", "Heading 1", "Heading 2", "Caption"):
            style = self.doc.styles[name]
            style.font.name = "Arial"
            style.font.color.rgb = RGBColor(0, 0, 0)
            style.font.size = Pt(10.5)
            style.paragraph_format.space_after = Pt(5)
            style.paragraph_format.line_spacing = 1.06
            set_language(style._element.get_or_add_rPr())
        remove_paragraph_border(self.doc.styles["Title"]._element.get_or_add_pPr())
        for default_properties in self.doc.styles.element.xpath("./w:docDefaults/w:rPrDefault/w:rPr"):
            set_language(default_properties)
        self.doc.styles["Title"].font.size = Pt(22)
        self.doc.styles["Heading 1"].font.size = Pt(14)
        self.doc.styles["Heading 1"].font.bold = True
        self.doc.styles["Heading 1"].paragraph_format.space_before = Pt(3)
        self.doc.styles["Heading 1"].paragraph_format.space_after = Pt(8)
        self.doc.styles["Heading 2"].font.size = Pt(11)
        self.doc.styles["Heading 2"].font.bold = True
        self.doc.styles["Caption"].font.size = Pt(9.5)
        self.doc.styles["Caption"].font.italic = False
        self.doc.core_properties.title = "Garras y Huellas módulo de carrito de compras"
        self.doc.core_properties.subject = "Informe técnico de la Unidad 2"
        self.doc.core_properties.author = "Grupo 6 del paralelo 6SB"
        self.doc.core_properties.keywords = "B2C, PHP, PDO, MariaDB, carrito, pedido simulado"
        header = section.header.paragraphs[0]
        header.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        set_font(header.add_run("Sistemas de Información Avanzada - Unidad 2"), 8)
        footer = section.footer.paragraphs[0]
        footer.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        set_font(footer.add_run("6SB - Grupo 6     "), 8)
        field = OxmlElement("w:fldSimple")
        field.set(qn("w:instr"), "PAGE")
        footer._p.append(field)

    def paragraph(self, text, bold=False, size=None, centered=False, keep=False):
        if "RESULTADO_PENDIENTE" in text or "PENDIENTE_" in text:
            raise ValueError("Un marcador pendiente intentó llegar al documento final.")
        self.text.append(text)
        paragraph = self.doc.add_paragraph()
        paragraph.paragraph_format.keep_together = keep
        if centered:
            paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
        set_font(paragraph.add_run(text), size or 10.5, bold)
        return paragraph

    def heading(self, title):
        clean = plain_title(title)
        self.text.append(clean)
        return self.doc.add_paragraph(clean, style="Heading 1")

    def subheading(self, text):
        clean = plain_title(text)
        self.text.append(clean)
        return self.doc.add_paragraph(clean, style="Heading 2")

    def page(self):
        self.doc.add_page_break()
        self.text.append("\f")
        self.page_count += 1

    def table(self, title, headers, rows, widths=None, size=9.5):
        self.table_number += 1
        caption = f"Tabla {self.table_number}  {title}"
        paragraph = self.paragraph(caption, bold=True, size=9.5)
        paragraph.paragraph_format.keep_with_next = True
        table = self.doc.add_table(rows=1, cols=len(headers))
        table.alignment = WD_TABLE_ALIGNMENT.CENTER
        table.autofit = False
        widths = widths or [TABLE_WIDTH / len(headers)] * len(headers)
        for column, width in zip(table.columns, widths):
            column.width = Cm(width)
        properties = table._tbl.tblPr
        borders = OxmlElement("w:tblBorders")
        for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
            border = OxmlElement("w:" + edge)
            border.set(qn("w:val"), "single")
            border.set(qn("w:sz"), "4")
            border.set(qn("w:color"), BORDER)
            borders.append(border)
        properties.append(borders)
        for row_index, values in enumerate([headers] + list(rows)):
            row = table.rows[0] if row_index == 0 else table.add_row()
            row_properties = row._tr.get_or_add_trPr()
            no_split = OxmlElement("w:cantSplit")
            row_properties.append(no_split)
            if row_index == 0:
                repeat = OxmlElement("w:tblHeader")
                row_properties.append(repeat)
            for index, (cell, value) in enumerate(zip(row.cells, values)):
                cell.width = Cm(widths[index])
                cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
                margins = OxmlElement("w:tcMar")
                for edge in ("top", "left", "bottom", "right"):
                    padding = OxmlElement("w:" + edge)
                    padding.set(qn("w:w"), "80")
                    padding.set(qn("w:type"), "dxa")
                    margins.append(padding)
                cell._tc.get_or_add_tcPr().append(margins)
                paragraph = cell.paragraphs[0]
                paragraph.paragraph_format.space_after = Pt(0)
                paragraph.paragraph_format.line_spacing = 1.02
                value = str(value)
                if "PENDIENTE_" in value or "RESULTADO_PENDIENTE" in value:
                    raise ValueError("Una tabla conserva un marcador pendiente.")
                if index == 0 and widths[index] <= 2:
                    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
                set_font(paragraph.add_run(value), size, row_index == 0,
                         "FFFFFF" if row_index == 0 else "000000")
                shade(cell, DARK_BLUE if row_index == 0 else (LIGHT_BLUE if row_index % 2 == 0 else "FFFFFF"))
            self.text.append(" | ".join(str(value) for value in values))
        after = self.doc.add_paragraph()
        after.paragraph_format.space_after = Pt(2)
        after.paragraph_format.space_before = Pt(0)
        set_font(after.add_run(""), 1)
        return table

    def picture(self, filename, title, description, width=15.5):
        source = EVIDENCE / filename
        if not source.is_file() and source.suffix.lower() == ".png":
            source = source.with_suffix(".jpg")
        paragraph = self.doc.add_paragraph()
        paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
        paragraph.paragraph_format.space_before = Pt(3)
        paragraph.paragraph_format.space_after = Pt(3)
        paragraph.paragraph_format.keep_with_next = True
        picture = paragraph.add_run().add_picture(str(source), width=Cm(width))
        picture._inline.docPr.set("descr", title)
        self.paragraph(title, bold=True, size=9.5, keep=True)
        self.paragraph(description, size=10, keep=True)

    def save(self):
        if self.page_count != 13:
            raise ValueError("La estructura esperada es portada, once páginas de desarrollo y bibliografía.")
        final_text = "\n".join(self.text)
        if "RESULTADO_PENDIENTE" in final_text or "PENDIENTE_" in final_text:
            raise ValueError("El informe conserva un marcador de borrador.")
        OUTPUT.parent.mkdir(parents=True, exist_ok=True)
        TEXT_OUTPUT.parent.mkdir(parents=True, exist_ok=True)
        self.doc.save(OUTPUT)
        TEXT_OUTPUT.write_text(final_text + "\n", encoding="utf-8")


def cover(report, content):
    data = content["portada"]
    report.paragraph(data["institucion"].upper(), bold=True, size=15, centered=True)
    report.paragraph(data["facultad_segun_avance"], centered=True)
    report.paragraph(data["carrera_segun_avance"], centered=True)
    report.paragraph("Sistemas de Información Avanzada", bold=True, centered=True)
    report.paragraph("Unidad 2 - Semanas 6 a 8", centered=True)
    report.paragraph("", size=14)
    title = report.doc.add_paragraph("Garras y Huellas", style="Title")
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    remove_paragraph_border(title._p.get_or_add_pPr())
    report.text.append("Garras y Huellas")
    report.paragraph("Módulo de catálogo carrito de compras y pedidos simulados", bold=True, size=15, centered=True)
    report.paragraph("Informe técnico de la tarea autónoma integradora", centered=True)
    report.paragraph("", size=12)
    report.paragraph("Docente  " + data["docente_segun_avance"], centered=True)
    report.paragraph("Paralelo 6SB - Grupo 6", bold=True, centered=True)
    report.paragraph("Integrantes", bold=True, centered=True)
    for member in data["integrantes"]:
        report.paragraph(member["nombre"], centered=True)
    report.paragraph("", size=9)
    report.paragraph("Noviembre y diciembre de 2026", centered=True)
    report.paragraph("Entrega prevista el 2 de diciembre de 2026", centered=True)
    report.paragraph("PHP y MySQL en Railway; ejecución local compatible con XAMPP", size=10, centered=True)
    publication = data.get("publicacion", {})
    verified_links = []
    for key, label in (("repositorio", "Repositorio público"), ("demo", "Sitio web público")):
        item = publication.get(key, {})
        if item.get("estado_verificado") == "VERIFICADO":
            url = item.get("url")
            if not isinstance(url, str) or not url.startswith("https://"):
                raise ValueError("El enlace verificado de publicación debe ser una URL HTTPS.")
            verified_links.append((label, url))
    for label, url in verified_links:
        paragraph = report.paragraph(label + "  ", size=9, centered=True)
        link = OxmlElement("w:hyperlink")
        link.set(qn("r:id"), paragraph.part.relate_to(
            url, "http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink",
            is_external=True,
        ))
        run = OxmlElement("w:r")
        properties = OxmlElement("w:rPr")
        for tag, value in (("color", DARK_BLUE), ("sz", "18"), ("u", "single")):
            element = OxmlElement("w:" + tag)
            element.set(qn("w:val"), value)
            properties.append(element)
        run.append(properties)
        text = OxmlElement("w:t")
        text.text = url
        run.append(text)
        link.append(run)
        paragraph._p.append(link)
        report.text.append(url)
    if not verified_links:
        report.paragraph("Publicación en preparación", size=9, centered=True)


def build():
    content, sections, results, tests, metrics = load_inputs()
    report = Report()
    cover(report, content)
    required_passed = sum(tests[f"P0{number}"]["estado"] == "Cumple" for number in range(1, 7))
    run_date = datetime.fromisoformat(results["fecha"].replace("Z", "+00:00")).strftime("%d/%m/%Y")
    total_amount = currency(metrics["importe_simulado_usd"])
    average_amount = currency(metrics["ticket_promedio_usd"])
    cart_total = result_amount(tests["P03"], "55.50")

    # Página 1 de desarrollo.
    report.page()
    report.heading(sections[1]["titulo"])
    summary = (
        "Garras y Huellas dispone de un sistema académico para administrar clientes, mascotas, citas e historiales clínicos. "
        "La Unidad 2 amplía ese caso con un canal B2C para solicitar alimentos y accesorios con retiro en la clínica. "
        "La solución incorpora ocho productos en dos categorías, un carrito conservado en sesión PHP y pedidos persistentes en MariaDB. "
        "El comprador puede agregar artículos, cambiar cantidades, eliminarlos y revisar el importe antes de completar datos ficticios de contacto. "
        "La confirmación utiliza un pago expresamente SIMULADO y genera una constancia consultable mediante un token secreto. "
        "El servidor valida precios y existencias, coordina el stock con transacciones y evita duplicados mediante idempotencia. "
        f"La ejecución documentada registró {required_passed} de seis pruebas obligatorias con resultado Cumple. "
        f"El conjunto aislado generó {metrics['pedidos']} pedidos de prueba por {total_amount}. "
        "Las evidencias permiten revisar el recorrido y relacionarlo con los controles de integridad."
    )
    if not 120 <= len(summary.split()) <= 180:
        raise ValueError("El resumen debe conservar entre 120 y 180 palabras.")
    report.paragraph(summary)
    report.heading(sections[2]["titulo"])
    for paragraph in sections[2]["parrafos"]:
        report.paragraph(paragraph)
    reuse = sections[2]["tablas"][0]
    report.table(reuse["titulo"], reuse["columnas"], reuse["filas"], [4, 8.1, 4.9], size=9)

    # Página 2 de desarrollo.
    report.page()
    report.heading(sections[3]["titulo"])
    for paragraph in sections[3]["parrafos"]:
        report.paragraph(paragraph)
    catalog = sections[3]["tablas"][1]
    report.table(catalog["titulo"], catalog["columnas"], catalog["filas"], [3.1, 10.3, 3.6])
    report.paragraph(
        "Cada subtotal multiplica cantidad por precio vigente. El total suma esos subtotales. "
        "El retiro en clínica tiene un cargo de USD 0,00. Los precios se presentan como finales y el ejercicio "
        "aplica un pago SIMULADO con información ficticia.", size=10
    )

    # Página 3 de desarrollo.
    report.page()
    report.heading(sections[4]["titulo"])
    report.paragraph(sections[4]["parrafos"][0])
    requirements = sections[4]["tablas"][0]
    report.table(requirements["titulo"], requirements["columnas"], requirements["filas"], [1.6, 7.2, 8.2], size=9)
    report.picture("flujo_compra.png", "Diagrama del recorrido de compra",
                   "El carrito vacío, las cantidades inválidas y el stock insuficiente bloquean la confirmación. "
                   "La operación válida registra el pedido y permite consultar su constancia.", width=16.5)

    # Página 4 de desarrollo.
    report.page()
    report.heading(sections[5]["titulo"])
    for paragraph in sections[5]["parrafos"]:
        report.paragraph(paragraph)
    model = sections[5]["tablas"][0]
    report.table(model["titulo"], model["columnas"], model["filas"], [4.3, 7.7, 5], size=9)
    for relationship in sections[5]["relaciones"]:
        report.paragraph(relationship, size=9.5)
    report.paragraph(sections[5]["parrafos_cierre"][0])

    captions = (
        "El catálogo presenta ocho productos distribuidos en Alimentos y Accesorios. Cada ficha informa precio en USD, "
        "disponibilidad y acceso a la acción de agregar al carrito.",
        "El carrito contiene un alimento para perro adulto y un collar ajustable. Las cantidades y los subtotales "
        "permiten verificar el resumen económico antes de continuar.",
        "La cantidad de alimento para perro adulto se actualiza a tres unidades. La línea del collar permanece en el carrito "
        "y el servidor recalcula el total de ambos artículos.",
        f"El collar se elimina del carrito y permanecen tres unidades de alimento. El total resultante es {currency(cart_total)}, "
        "coherente con el precio unitario de USD 18,50.",
        "El campo de cantidad bloquea una solicitud superior a las unidades disponibles. La prueba P04 "
        "comprueba además el rechazo del exceso de stock en el servidor y la conservación de los registros.",
        f"La constancia identifica el pedido confirmado de tres unidades de alimento por {currency(cart_total)}. "
        "Su detalle queda persistido y la pantalla indica que el pago es SIMULADO y que corresponde retiro en clínica.",
    )
    figures = sections[6]["figuras"]
    for offset in (0, 2, 4):
        # Páginas 5, 6 y 7 de desarrollo.
        report.page()
        report.heading(sections[6]["titulo"] if offset == 0 else "6 Evidencias de implementación continuación")
        for figure, description in zip(figures[offset:offset + 2], captions[offset:offset + 2]):
            report.picture(figure["archivo"], f"Figura {figure['numero']}  {figure['titulo']}", description)

    # Página 8 de desarrollo.
    report.page()
    report.heading(sections[7]["titulo"])
    report.paragraph(
        f"La batería se ejecutó el {run_date} en {results['entorno']}. El registro contiene {results['total']} comprobaciones "
        f"y {results['correctas']} resultados Cumple. La base de pruebas es temporal y se elimina al finalizar. "
        "Las figuras documentan el mismo recorrido funcional con datos ficticios."
    )
    rows = []
    for case in sections[7]["pruebas"]:
        observed = tests[case["id"]]
        rows.append([case["id"], case["resultado_esperado"], observed["resultado"], observed["estado"]])
    report.table("Pruebas funcionales obligatorias", ["Prueba", "Resultado esperado", "Resultado obtenido", "Estado"],
                 rows, [1.6, 5.2, 8, 2.2], size=9)
    extra_codes = ("RF01", "T07", "T08", "T09", "T10", "T11", "T12")
    extra_rows = [[code, tests[code]["prueba"], tests[code]["estado"]] for code in extra_codes if code in tests]
    report.table("Comprobaciones adicionales de integridad", ["ID", "Comprobación", "Estado"],
                 extra_rows, [1.3, 13.5, 2.2], size=9)
    report.paragraph("El archivo pruebas/comercio.mjs contiene las solicitudes y aserciones. "
                     "docs/unidad2/resultados_pruebas.json conserva el resultado de cada caso.", size=9.5)

    # Página 9 de desarrollo.
    report.page()
    report.heading(sections[8]["titulo"])
    for paragraph in sections[8]["parrafos"]:
        report.paragraph(paragraph)
    risk = sections[8]["tablas"][0]
    risk_cases = ("T07", "P04 y T10", "P05", "T09", "T09", "P05 y figura 6")
    risk_rows = [row[:3] + [case] for row, case in zip(risk["filas"], risk_cases)]
    report.table(risk["titulo"], risk["columnas"], risk_rows, [3.3, 3.7, 7.3, 2.7], size=9)
    report.paragraph(sections[8]["parrafos_cierre"][0])

    # Página 10 de desarrollo.
    report.page()
    report.heading(sections[9]["titulo"])
    for paragraph in sections[9]["parrafos"]:
        report.paragraph(paragraph)
    indicators = sections[9]["indicadores"]
    report.table(
        "Indicadores obtenidos del conjunto aislado",
        ["Indicador", "Cálculo", "Valor de prueba", "Datos necesarios"],
        [
            [indicators[0]["nombre"], "Conteo de pedidos confirmados distintos", str(metrics["pedidos"]),
             "ID, fecha y estado de la cabecera"],
            [indicators[1]["nombre"], f"{total_amount} / {metrics['pedidos']} pedidos", average_amount,
             "ID, fecha, estado y total de la cabecera"],
        ], [4.2, 5.1, 3, 4.7], size=10
    )
    report.paragraph(
        f"El conjunto de pruebas registró {metrics['pedidos']} pedidos confirmados por {total_amount}. "
        f"Su importe promedio fue {average_amount}. Estos valores corresponden a solicitudes del ejercicio "
        "y permiten comprobar el cálculo de los indicadores."
    )
    report.subheading("Interpretación y control de calidad")
    for indicator in indicators:
        report.paragraph(indicator["control_calidad"] + " " + indicator["uso_gerencial"])
    for paragraph in sections[9]["parrafos_cierre"]:
        report.paragraph(paragraph)

    # Página 11 de desarrollo.
    report.page()
    report.heading(sections[10]["titulo"])
    report.paragraph(
        f"La ejecución registró {required_passed} de seis pruebas funcionales obligatorias con estado Cumple. "
        "El catálogo, las operaciones del carrito, el control de stock, la confirmación y la consulta se contrastaron "
        "con respuestas del servidor y registros de MariaDB. Los resultados adicionales documentan reintentos, "
        "CSRF, competencia por la última unidad y migración repetible. La publicación superó diez pruebas HTTP en Railway."
    )
    failures = [case for case in tests.values() if case["estado"] != "Cumple"]
    if failures:
        report.paragraph("La ejecución conservó las siguientes desviaciones " + ". ".join(
            case["id"] + " " + case["resultado"] for case in failures
        ))
    report.paragraph(
        "El alcance académico utiliza pago SIMULADO, datos ficticios, Railway y XAMPP y retiro en clínica. "
        "La evaluación corresponde a los casos y al ambiente documentados. Para una siguiente versión se recomienda "
        "definir preparación y retiro, disponibilidad operativa y conciliación del inventario. La decisión comercial "
        "propuesta es mantener un surtido acotado y evaluar su ampliación con pedidos de un piloto autorizado."
    )
    report.heading(sections[11]["titulo"])
    report.paragraph(
        "El módulo vincula el caso veterinario con un recorrido B2C verificable. La integridad depende de coordinar "
        "catálogo, carrito, inventario y persistencia. Las pruebas registradas aportan evidencia para revisar esa coordinación."
    )
    report.paragraph(sections[11]["nota_distribucion"], size=9.5)
    contributions = []
    for member in sections[11]["contribuciones"]:
        components = ", ".join(member["componentes_entregados"])
        contributions.append([
            member["integrante"],
            member["responsabilidad_asignada"] + ". " + components,
            member["conclusion_del_area"],
        ])
    report.table(sections[11]["titulo_tabla_contribuciones"],
                 ["Integrante", "Responsabilidad asignada y componente entregado", "Conclusión del área"],
                 contributions, [3.7, 7, 6.3], size=8.5)

    # Bibliografía fuera del desarrollo.
    report.page()
    report.heading(sections[12]["titulo"])
    ordered_references = sorted(
        sections[12]["referencias"],
        key=lambda reference: unicodedata.normalize("NFKD", reference["apa7"]).casefold(),
    )
    for reference in ordered_references:
        if reference["id"] == "LOCAL_MODELO_DATOS":
            continue
        text = reference["apa7"]
        if reference.get("url"):
            text += " " + reference["url"]
        paragraph = report.paragraph(text, size=9.3)
        paragraph.paragraph_format.space_after = Pt(7)
        paragraph.paragraph_format.left_indent = Cm(0.6)
        paragraph.paragraph_format.first_line_indent = Cm(-0.6)
    report.paragraph("Documentación técnica consultada el 28 de noviembre de 2026.", size=9)
    report.subheading("Herramientas y uso de inteligencia artificial")
    report.paragraph(
        "Se utilizaron PHP 8 con PDO, MariaDB, Apache de XAMPP, HTML, CSS y formularios para ejecutar el módulo comercial. "
        "Node.js ejecutó las pruebas automatizadas escritas en JavaScript. El sistema clínico base conserva su JavaScript "
        "para la navegación interna. La documentación, las pruebas y las capturas acompañan al código de la entrega.", size=9.5
    )
    report.paragraph(sections[12]["declaracion_ia"], size=9.5)
    report.save()
    print("Informe generado " + str(OUTPUT))
    print("Estructura prevista de 13 páginas con 11 páginas de desarrollo")
    print("Texto de inspección " + str(TEXT_OUTPUT))


if __name__ == "__main__":
    try:
        build()
    except (OSError, KeyError, ValueError, json.JSONDecodeError) as error:
        raise SystemExit("No se generó el informe. " + str(error)) from error
