"""Completa la plantilla docente conservando sus estilos y las partes OOXML ajenas al contenido.

Uso: python tools/adaptar_informe_plantilla.py --plantilla ruta/al/archivo.docx
La salida debe abrirse y revisarse en Word antes de sustituir la entrega publicada.
"""
from argparse import ArgumentParser
from copy import deepcopy
from decimal import Decimal
from hashlib import sha256
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import json
import re
import unicodedata

from lxml import etree as E
from PIL import Image

ROOT = Path(__file__).resolve().parents[1]
REFERENCE_SHA = 'e3c33be24c31b8d4a498834dbd383c26a3d1c47e543f7b8f4bb06b3c0c5864a0'
NS = {
    'w': 'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'r': 'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
    'wp': 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing',
    'a': 'http://schemas.openxmlformats.org/drawingml/2006/main',
    'pic': 'http://schemas.openxmlformats.org/drawingml/2006/picture',
    'pr': 'http://schemas.openxmlformats.org/package/2006/relationships',
    'ct': 'http://schemas.openxmlformats.org/package/2006/content-types',
}
EDITABLE = {'word/document.xml', 'word/_rels/document.xml.rels', '[Content_Types].xml',
            'docProps/core.xml', 'docProps/app.xml', 'word/footer1.xml'}


def q(tag):
    prefix, local = tag.split(':')
    return '{' + NS[prefix] + '}' + local


def child(parent, tag, **attrs):
    node = E.SubElement(parent, q(tag))
    for key, value in attrs.items():
        node.set(q('w:' + key), str(value))
    return node


def ensure(parent, tag, **attrs):
    node = parent.find(q(tag))
    if node is None:
        node = child(parent, tag)
    for key, value in attrs.items():
        node.set(q('w:' + key), str(value))
    return node


def xml(node):
    return E.tostring(node, xml_declaration=True, encoding='UTF-8', standalone=True)


class FilledTemplate:
    def __init__(self, reference):
        source = reference.read_bytes()
        if sha256(source).hexdigest() != REFERENCE_SHA:
            raise ValueError('La plantilla no coincide con la referencia revisada.')
        with ZipFile(reference) as package:
            self.parts = {name: package.read(name) for name in package.namelist()}
        self.original = dict(self.parts)
        self.document = E.fromstring(self.parts['word/document.xml'])
        self.body = self.document.find('w:body', NS)
        self.source = list(self.body)
        self.rels = E.fromstring(self.parts['word/_rels/document.xml.rels'])
        self.types = E.fromstring(self.parts['[Content_Types].xml'])
        self.draw_id = 100
        self.link_id = 100
        self.text = []

    def set_text(self, p, text, bold=None):
        properties = p.find('w:pPr', NS)
        run_properties = p.find('w:r/w:rPr', NS)
        run_properties = deepcopy(run_properties) if run_properties is not None else E.Element(q('w:rPr'))
        starts = [deepcopy(x) for x in p.findall('w:bookmarkStart', NS)]
        ends = [deepcopy(x) for x in p.findall('w:bookmarkEnd', NS)]
        for node in list(p):
            if node is not properties:
                p.remove(node)
        for node in starts:
            p.append(node)
        if bold is not None:
            ensure(run_properties, 'w:b', val='1' if bold else '0')
        ensure(run_properties, 'w:lang', val='es-EC')
        for i, line in enumerate(str(text).split('\n')):
            run = child(p, 'w:r')
            run.append(deepcopy(run_properties))
            if i:
                child(run, 'w:br')
            t = child(run, 'w:t')
            t.set('{http://www.w3.org/XML/1998/namespace}space', 'preserve')
            t.text = line
        for node in ends:
            p.append(node)
        self.text.append(str(text))
        return p

    def paragraph(self, text, prototype=9, *, page=False, keep=False, bold=None, centered=False):
        p = deepcopy(self.source[prototype])
        for attr in list(p.attrib):
            if attr.endswith(('paraId', 'textId')):
                del p.attrib[attr]
        for node in p.xpath('.//w:bookmarkStart | .//w:bookmarkEnd', namespaces=NS):
            node.getparent().remove(node)
        properties = ensure(p, 'w:pPr')
        for tag in ('w:sectPr', 'w:numPr'):
            for node in properties.findall(tag, NS):
                properties.remove(node)
        if page:
            ensure(properties, 'w:pageBreakBefore')
        if keep:
            ensure(properties, 'w:keepNext')
        if centered:
            ensure(properties, 'w:jc', val='center')
        return self.set_text(p, text, bold)

    def heading(self, index, *, page=False):
        p = deepcopy(self.source[index])
        properties = ensure(p, 'w:pPr')
        ensure(properties, 'w:keepNext')
        if page:
            ensure(properties, 'w:pageBreakBefore')
        return p

    def table(self, index, rows, headers=None):
        table = deepcopy(self.source[index])
        originals = table.findall('w:tr', NS)
        header = originals[0]
        ensure(ensure(header, 'w:trPr'), 'w:tblHeader')
        if headers:
            for cell, value in zip(header.findall('w:tc', NS), headers):
                self.cell(cell, value)
        for row in originals[1:]:
            table.remove(row)
        for offset, values in enumerate(rows):
            row = deepcopy(originals[1 + offset % (len(originals) - 1)])
            properties = ensure(row, 'w:trPr')
            ensure(properties, 'w:cantSplit')
            for height in properties.findall('w:trHeight', NS):
                if height.get(q('w:hRule')) == 'exact':
                    height.set(q('w:hRule'), 'atLeast')
            for cell, value in zip(row.findall('w:tc', NS), values):
                self.cell(cell, value)
            if index == 64:
                # La fila opcional del formulario contiene una sangría cero aislada.
                first = row.find('w:tc/w:p', NS)
                old_properties = first.find('w:pPr', NS)
                if old_properties is not None:
                    first.remove(old_properties)
                first.insert(0, deepcopy(originals[1].find('w:tc/w:p/w:pPr', NS)))
            table.append(row)
        return table

    def cell(self, cell, text):
        prototype = cell.find('w:p', NS)
        p = deepcopy(prototype)
        for attr in list(p.attrib):
            if attr.endswith(('paraId', 'textId')):
                del p.attrib[attr]
        for node in list(cell):
            if node.tag != q('w:tcPr'):
                cell.remove(node)
        self.set_text(p, text)
        for run in p.findall('w:r', NS):
            properties = ensure(run, 'w:rPr')
            ensure(properties, 'w:sz', val='17')
            ensure(properties, 'w:szCs', val='17')
        cell.append(p)

    def hyperlink(self, p, label, url):
        self.link_id += 1
        rid = 'rIdGyHLink' + str(self.link_id)
        relation = E.SubElement(self.rels, '{' + NS['pr'] + '}Relationship')
        relation.attrib.update({'Id':rid, 'Type':NS['r'] + '/hyperlink', 'Target':url, 'TargetMode':'External'})
        self.set_text(p, label + ' ')
        hyperlink = E.SubElement(p, q('w:hyperlink'), {q('r:id'): rid})
        run = child(hyperlink, 'w:r')
        properties = child(run, 'w:rPr')
        ensure(properties, 'w:color', val='00562C')
        ensure(properties, 'w:u', val='single')
        # El enlace conserva el tamaño de la celda de identificación.
        ensure(properties, 'w:sz', val='17')
        child(run, 'w:t').text = url
        self.text.append(url)

    def picture(self, filename, title, description, *, width=15.5, page=False):
        source = ROOT / 'docs/unidad2/evidencias' / filename
        with Image.open(source) as picture:
            px, py = picture.size
        self.draw_id += 1
        rid = 'rIdGyHImage' + str(self.draw_id)
        target = 'media/gyh_' + source.name
        self.parts['word/' + target] = source.read_bytes()
        relation = E.SubElement(self.rels, '{' + NS['pr'] + '}Relationship')
        relation.attrib.update({'Id':rid, 'Type':NS['r'] + '/image', 'Target':target})
        extension = source.suffix[1:].lower()
        if not any(x.get('Extension') == extension for x in self.types):
            E.SubElement(self.types, '{' + NS['ct'] + '}Default', Extension=extension,
                         ContentType='image/png' if extension == 'png' else 'image/jpeg')
        cx = round(width * 360000)
        cy = round(cx * py / px)
        caption = self.paragraph(title, prototype=4, page=page, keep=True)
        p = self.paragraph('', centered=True, keep=True)
        run = child(p, 'w:r')
        drawing = child(run, 'w:drawing')
        inline = E.SubElement(drawing, q('wp:inline'), distT='0', distB='0', distL='0', distR='0')
        E.SubElement(inline, q('wp:extent'), cx=str(cx), cy=str(cy))
        E.SubElement(inline, q('wp:docPr'), id=str(self.draw_id), name=filename, descr=title)
        frame = E.SubElement(inline, q('wp:cNvGraphicFramePr'))
        E.SubElement(frame, q('a:graphicFrameLocks'), noChangeAspect='1')
        graphic = E.SubElement(inline, q('a:graphic'))
        data = E.SubElement(graphic, q('a:graphicData'), uri=NS['pic'])
        pic = E.SubElement(data, q('pic:pic'))
        nv = E.SubElement(pic, q('pic:nvPicPr'))
        E.SubElement(nv, q('pic:cNvPr'), id='0', name=filename)
        E.SubElement(nv, q('pic:cNvPicPr'))
        fill = E.SubElement(pic, q('pic:blipFill'))
        E.SubElement(fill, q('a:blip'), {q('r:embed'): rid})
        stretch = E.SubElement(fill, q('a:stretch'))
        E.SubElement(stretch, q('a:fillRect'))
        shape = E.SubElement(pic, q('pic:spPr'))
        transform = E.SubElement(shape, q('a:xfrm'))
        E.SubElement(transform, q('a:off'), x='0', y='0')
        E.SubElement(transform, q('a:ext'), cx=str(cx), cy=str(cy))
        geometry = E.SubElement(shape, q('a:prstGeom'), prst='rect')
        E.SubElement(geometry, q('a:avLst'))
        return [caption, p, self.paragraph(description)]

    def save(self, destination, verified_pages=None):
        self.parts['word/document.xml'] = xml(self.document)
        self.parts['word/_rels/document.xml.rels'] = xml(self.rels)
        self.parts['[Content_Types].xml'] = xml(self.types)
        footer = E.fromstring(self.parts['word/footer1.xml'])
        # El texto se divide en varios runs y se repite en Choice/Fallback.
        for paragraph in footer.xpath('//w:p[not(.//w:p)]', namespaces=NS):
            labels = paragraph.xpath('.//w:t', namespaces=NS)
            joined = ''.join(t.text or '' for t in labels)
            if 'Guía y plantilla de proyecto' in joined:
                labels[0].text = joined.replace('Guía y plantilla de proyecto', 'Informe técnico · Grupo 6')
                for t in labels[1:]:
                    t.text = ''
        self.parts['word/footer1.xml'] = xml(footer)
        core = E.fromstring(self.parts['docProps/core.xml'])
        metadata = {'{http://purl.org/dc/elements/1.1/}title': 'Garras y Huellas módulo de carrito de compras',
                    '{http://purl.org/dc/elements/1.1/}creator': 'Grupo 6 del paralelo 6SB',
                    '{http://schemas.openxmlformats.org/package/2006/metadata/core-properties}lastModifiedBy': 'Grupo 6 con asistencia de Codex'}
        for tag, value in metadata.items():
            node = core.find(tag)
            if node is None:
                node = E.SubElement(core, tag)
            node.text = value
        self.parts['docProps/core.xml'] = xml(core)
        if verified_pages is not None:
            app = E.fromstring(self.parts['docProps/app.xml'])
            app.find('{http://schemas.openxmlformats.org/officeDocument/2006/extended-properties}Pages').text = str(verified_pages)
            self.parts['docProps/app.xml'] = xml(app)
        final_text = ' '.join(self.document.xpath('//w:t/text()', namespaces=NS))
        if re.search(r'\[(?:Escriba|Inserte|Nombre|Requerimiento|Cómo|Qué|Riesgo|Impacto|Actividad|Detalle)', final_text):
            raise ValueError('La copia conserva un campo de respuesta vacío.')
        if len(self.document.xpath('./w:body/w:p/w:pPr/w:numPr', namespaces=NS)) != 12:
            raise ValueError('La numeración debe conservar los doce apartados originales.')
        if len(self.document.xpath('//w:sectPr', namespaces=NS)) != 4:
            raise ValueError('Debe conservarse la geometría de las cuatro secciones.')
        original_doc = E.fromstring(self.original['word/document.xml'])
        bookmarks = lambda doc: {(p.get(q('w:id')), p.get(q('w:name'))) for p in doc.xpath('//w:bookmarkStart', namespaces=NS)}
        if bookmarks(original_doc) != bookmarks(self.document):
            raise ValueError('Deben conservarse todos los marcadores de la referencia.')
        for name, original in self.original.items():
            if name not in EDITABLE and self.parts[name] != original:
                raise ValueError('Se modificó una parte que debía preservarse: ' + name)
        if len(self.document.xpath('//w:drawing', namespaces=NS)) != 7:
            raise ValueError('Falta alguna de las seis capturas o el diagrama.')
        destination.parent.mkdir(parents=True, exist_ok=True)
        with ZipFile(destination, 'w', ZIP_DEFLATED) as package:
            for name, value in self.parts.items():
                package.writestr(name, value)
        audit = {
            'plantilla_sha256': REFERENCE_SHA,
            'partes_preservadas': [name for name in self.original if name not in EDITABLE],
            'partes_modificadas': [name for name in self.original if self.original[name] != self.parts[name]],
            'secciones_word': 4, 'apartados_numerados': 12, 'imagenes': 7,
            'tablas': len(self.document.xpath('//w:tbl', namespaces=NS)),
            'salida': str(destination),
        }
        (ROOT / 'tmp/plantilla_unidad2').mkdir(parents=True, exist_ok=True)
        (ROOT / 'tmp/plantilla_unidad2/auditoria_adaptacion.json').write_text(json.dumps(audit, indent=2, ensure_ascii=False), encoding='utf-8')
        print(json.dumps(audit, ensure_ascii=False))


def build(reference, destination, verified_pages=None):
    content = json.loads((ROOT / 'docs/unidad2/contenido_informe.json').read_text(encoding='utf-8'))
    s = {section['numero']: section for section in content['secciones']}
    results = json.loads((ROOT / 'docs/unidad2/resultados_pruebas.json').read_text(encoding='utf-8'))
    tests = {case['id']: case for case in results['pruebas']}
    for filename, expected in [('resultados_pruebas.json', 13), ('resultados_despliegue.json', 4), ('resultados_publicacion.json', 10)]:
        run = json.loads((ROOT / 'docs/unidad2' / filename).read_text(encoding='utf-8'))
        if run['correctas'] != expected or run['total'] != expected:
            raise ValueError('El registro de pruebas no coincide con la entrega verificada.')
    r = FilledTemplate(reference)
    replacements = {}
    cover = content['portada']
    members = '\n'.join(x['nombre'] + ' · ' + x['responsabilidad'] for x in cover['integrantes'])
    identification = r.table(6, [
        ['Institución', cover['institucion']],
        ['Asignatura / unidad', 'Sistemas de Información Avanzada · Unidad 2 · Semanas 6, 7 y 8'],
        ['Título del proyecto', 'Garras y Huellas · Módulo de catálogo, carrito de compras y pedidos simulados'],
        ['Paralelo / grupo', '6SB / Grupo 6'],
        ['Integrantes y roles', members],
        ['Repositorio / demo', ''],
        ['Fecha de entrega', '2 de diciembre de 2026 · hora de cierre según Moodle'],
    ], ['DATOS', 'INFORMACIÓN DEL EQUIPO'])
    link_cell = identification.findall('w:tr', NS)[6].findall('w:tc', NS)[1]
    base = link_cell.find('w:p', NS)
    r.hyperlink(base, 'Repositorio', cover['publicacion']['repositorio']['url'])
    second = deepcopy(base)
    link_cell.append(second)
    r.hyperlink(second, 'Tienda pública', cover['publicacion']['demo']['url'])
    title = r.set_text(deepcopy(r.source[1]), 'Garras y Huellas')
    subtitle = r.paragraph('Informe técnico del módulo de carrito de compras', prototype=4)
    cover_heading = r.set_text(deepcopy(r.source[4]), 'Portada e identificación del equipo')
    replacements[0] = [title, subtitle, cover_heading, identification,
                       r.paragraph('Docente: ' + cover['docente_segun_avance']),
                       r.paragraph('Datos ficticios y pago SIMULADO · Noviembre de 2026'), deepcopy(r.source[0])]
    replacements[1] = replacements[2] = replacements[4] = replacements[6] = []
    summary = (
        'Garras y Huellas dispone de un sistema académico para administrar clientes, mascotas, citas e historiales clínicos. '
        'La Unidad 2 amplía ese caso con un canal B2C para solicitar alimentos y accesorios con retiro en la clínica. '
        'La solución incorpora ocho productos en dos categorías, un carrito conservado en sesión PHP y pedidos persistentes. '
        'El comprador puede agregar artículos, cambiar cantidades, eliminarlos y revisar el importe antes de completar datos ficticios de contacto. '
        'La confirmación utiliza un pago expresamente SIMULADO y genera una constancia consultable mediante un enlace privado. '
        'El servidor valida precios y existencias, coordina el stock con transacciones y evita duplicados mediante idempotencia. '
        'La ejecución documentada superó seis pruebas funcionales obligatorias y las comprobaciones adicionales. '
        'El sistema está publicado en Railway con PHP y MySQL y su código está disponible en GitHub. '
        'Las evidencias permiten revisar el recorrido y relacionarlo con los controles de integridad.'
    )
    assert 120 <= len(summary.split()) <= 180
    replacements[8] = [r.heading(8)]
    replacements[9] = [r.paragraph(summary)]
    replacements[15] = [r.paragraph(p) for p in s[2]['parrafos']]
    reuse = s[2]['tablas'][0]['filas']
    replacements[17] = [r.table(17, [[row[0], row[1] + ' Evidencia: ' + row[2]] for row in reuse])]
    replacements[20] = [r.heading(20, page=True)]
    replacements[21] = [r.paragraph(p) for p in s[3]['parrafos']]
    catalog = s[3]['tablas'][1]
    replacements[22] = [r.paragraph(catalog['titulo'], prototype=4, keep=True),
                        r.table(40, catalog['filas'], catalog['columnas']),
                        r.paragraph('Los precios iniciales se expresan en USD. No se añaden impuestos, descuentos ni cargos de envío. El retiro en clínica no tiene costo en la demostración. El pago es SIMULADO.')]
    replacements[26] = [r.heading(26, page=True)]
    replacements[27] = [r.paragraph(s[4]['parrafos'][0])]
    requirements = s[4]['tablas'][0]['filas']
    replacements[29] = [r.table(29, requirements[:6])]
    replacements[30] = [deepcopy(r.source[30])]
    replacements[31] = [r.paragraph('Requerimientos funcionales continuación', prototype=4, page=True, keep=True), r.table(31, requirements[6:])]
    replacements[33] = r.picture('flujo_compra.png', 'Recorrido de compra del catálogo a la constancia',
        'El carrito vacío impide avanzar. Las cantidades inválidas o el stock insuficiente generan un error y conservan la selección. La operación válida registra el pedido, descuenta existencias y permite consultar la constancia mediante su enlace privado.', width=13.5)
    replacements[37] = [r.heading(37)]
    replacements[38] = [r.paragraph(
        'La interfaz utiliza PHP 8.2, HTML, CSS y formularios. index.php dirige las rutas, app/commerce.php aplica las reglas comerciales y app/commerce_views.php presenta las vistas. PDO conecta las consultas preparadas con MySQL 8 en Railway. Docker y GitHub permiten desplegar la rama main; XAMPP con MariaDB conserva la ejecución local.'),
        r.paragraph('El carrito guarda identificadores y cantidades en la sesión PHP; obtiene precios y stock del servidor en cada lectura. El cálculo usa centavos enteros. El pedido y su detalle conservan el nombre y precio aplicados para mantener la trazabilidad de la operación (The PHP Group, s. f.-a, s. f.-b).')]
    replacements[40] = [r.table(40, s[5]['tablas'][0]['filas'])]
    replacements[42] = [r.paragraph('Una categoría agrupa productos; un pedido contiene uno o más detalles y un producto puede aparecer en distintos detalles. La confirmación bloquea existencias en un orden estable, valida stock y contacto, registra la cabecera y las líneas y descuenta stock en una transacción. Si falla una condición, revierte los cambios. La clave única de confirmación impide duplicados y el token privado permite consultar la constancia (Oracle, s. f.).')]
    captions = [
        'El catálogo muestra ocho productos en Alimentos y Accesorios. Cada ficha informa el precio en USD, las unidades disponibles y la acción de agregar al carrito. La semilla y la prueba RF01 corroboran la cantidad total de productos y categorías.',
        'El carrito contiene un alimento para perro adulto y un collar ajustable, con una unidad de cada uno. Los subtotales de USD 18,50 y USD 7,25 producen un total de USD 25,75 y permiten revisar la selección antes de confirmar.',
        'La cantidad de alimento para perro adulto cambia a tres unidades. El collar permanece con una unidad y el servidor recalcula el total a USD 62,75. El resultado demuestra la actualización de cantidad sin duplicar las líneas del carrito.',
        'El collar se elimina y permanecen tres unidades de alimento para perro adulto. El total baja a USD 55,50, resultado coherente con tres unidades a USD 18,50. La selección restante se mantiene disponible para continuar.',
        'El campo de cantidad informa que la solicitud supera las unidades disponibles. La prueba P04 verifica además el rechazo del exceso en el servidor. Captura y prueba proceden de conjuntos ficticios distintos y tienen existencias iniciales diferentes.',
        'La constancia muestra un pedido registrado de tres unidades de alimento por USD 55,50. Incluye código, detalle y pago SIMULADO, con retiro en clínica. La consulta por enlace privado recupera la información persistida sin exigir una compra nueva.',
    ]
    short = [
        'Ocho productos, dos categorías y precios en USD; también verificado en RF01.',
        'Alimento y collar, una unidad de cada uno: total USD 25,75.',
        'Tres alimentos y un collar: total recalculado USD 62,75.',
        'Se retira el collar: permanecen tres alimentos por USD 55,50.',
        'Cantidad superior al stock bloqueada; P04 verifica la validación del servidor.',
        'Pedido persistido por USD 55,50 y constancia con pago SIMULADO.',
    ]
    figures = s[6]['figuras']
    matrix = [[f'Figura {f["numero"]}', f['titulo'], brief] for f, brief in zip(figures, short)]
    replacements[46] = [r.heading(46, page=True)]
    replacements[47] = [r.paragraph('Las seis capturas corresponden al módulo ejecutado con datos ficticios. La matriz permite ubicar la evidencia y cada imagen conserva una explicación del comportamiento observado.')]
    evidence = [r.table(49, matrix)]
    for i, (figure, description) in enumerate(zip(figures, captions)):
        evidence.extend(r.picture(Path(figure['archivo']).with_suffix('.jpg').name,
            f'Figura {i + 1}. {figure["titulo"]}', description, page=i in (1, 3, 5)))
    replacements[49] = evidence
    replacements[52] = [r.heading(52)]
    replacements[53] = [r.paragraph('La batería local ejecutó 13 comprobaciones en una base temporal de MariaDB, eliminada al finalizar. P01 a P06 cubren las operaciones obligatorias; los resultados completos se conservan en docs/unidad2/resultados_pruebas.json.')]
    test_rows = []
    labels = ['Agregar productos', 'Modificar cantidad', 'Eliminar artículo', 'Exceso de stock', 'Pedido válido', 'Campo vacío']
    for case, label in zip(s[7]['pruebas'], labels):
        observed = tests[case['id']]
        evidence_label = {'P01':'Figura 2', 'P02':'Figura 3', 'P03':'Figura 4', 'P04':'Figura 5 y prueba P04', 'P05':'Figura 6', 'P06':'prueba P06 del registro JSON'}[case['id']]
        test_rows.append([case['id'] + '. ' + label, case['resultado_esperado'], observed['resultado'] + '. Evidencia: ' + evidence_label + '.', observed['estado']])
    replacements[55] = [r.table(55, test_rows), r.paragraph('Las comprobaciones adicionales cubren reintentos, cantidades malformadas, CSRF, privacidad, compra simultánea de la última unidad, migración repetible y continuidad clínica. Se aprobaron también cuatro pruebas del instalador y diez pruebas HTTP de la publicación en Railway; cada ejecución conserva su propio registro.')]
    replacements[56] = [deepcopy(r.source[56])]
    replacements[57] = [r.heading(57, page=True), r.paragraph(s[8]['parrafos'][0])]
    risk_ids = ('T07', 'P04 y T10', 'P05', 'T09', 'T09', 'P05 y Figura 6')
    risk_rows = [[row[0], row[1], row[2] + ' Verificación: ' + code + '.'] for row, code in zip(s[8]['tablas'][0]['filas'], risk_ids)]
    replacements[59] = [r.table(59, risk_rows)] + [r.paragraph(p) for p in s[8]['parrafos'][1:]] + [r.paragraph(s[8]['parrafos_cierre'][0])]
    replacements[61] = [r.heading(61, page=True)]
    replacements[62] = [r.paragraph(p) for p in s[9]['parrafos']]
    indicators = s[9]['indicadores']
    metrics = results['metricas']
    money = lambda value: 'USD ' + format(Decimal(str(value)), '.2f').replace('.', ',')
    indicator_rows = [
        [indicators[0]['nombre'], f'Conteo de cabeceras confirmadas distintas. Valor del conjunto aislado: {metrics["pedidos"]} pedidos.', ', '.join(indicators[0]['datos_necesarios']) + '. ' + indicators[0]['uso_gerencial']],
        [indicators[1]['nombre'], f'Suma de totales / número de pedidos: {money(metrics["importe_simulado_usd"])} / {metrics["pedidos"]} = {money(metrics["ticket_promedio_usd"])}.', ', '.join(indicators[1]['datos_necesarios']) + '. ' + indicators[1]['uso_gerencial']],
    ]
    replacements[64] = [r.table(64, indicator_rows), r.paragraph('El período corresponde al conjunto aislado de pruebas del 28 de noviembre de 2026. Sus dos pedidos suman USD 61,25 y su importe promedio es USD 30,63. Estos valores no representan ventas reales ni los pedidos actuales de la base pública de Railway.')]
    replacements[64] += [r.paragraph(i['control_calidad']) for i in indicators] + [r.paragraph(p) for p in s[9]['parrafos_cierre']]
    replacements[67] = [r.heading(67, page=True)]
    replacements[68] = [r.paragraph('Se verificaron las seis operaciones funcionales obligatorias y las siete comprobaciones locales adicionales. El instalador superó cuatro casos de creación, conservación, rechazo de esquemas parciales y concurrencia. La publicación superó diez casos HTTP, incluidos un pedido simulado persistido y su consulta desde una sesión independiente.')]
    replacements[69] = [r.paragraph('El sitio público está disponible con HTTPS y el código se publica en la cuenta GitHub de Jorge Sanaguaray. El inventario se conserva al desplegar nuevas versiones. La disponibilidad del alojamiento gratuito está sujeta a los recursos y al crédito de Railway. El pago es SIMULADO; no se procesan tarjetas ni envíos reales. Se recomienda validar preparación, retiro y conciliación de inventario antes de un piloto operativo con un surtido acotado.')]
    replacements[73] = [r.heading(73)]
    replacements[74] = [r.paragraph(s[11]['conclusion_grupal']), r.paragraph(s[11]['nota_distribucion'])]
    contributions = [[m['integrante'], m['responsabilidad_asignada'], '\n'.join(m['componentes_entregados']) + '. Evidencia: ' + '; '.join(m['evidencia_del_proyecto'])] for m in s[11]['contribuciones']]
    replacements[76] = [r.table(76, contributions)]
    replacements[76] += [r.paragraph(m['integrante'] + ': ' + m['conclusion_del_area']) for m in s[11]['contribuciones']]
    replacements[79] = [r.heading(79, page=True)]
    refs = sorted(s[12]['referencias'], key=lambda value: unicodedata.normalize('NFKD', value['apa7']).casefold())
    references = []
    for ref in refs:
        if ref['id'] == 'LOCAL_MODELO_DATOS':
            continue
        text = ref['apa7'] + (' ' + ref['url'] if ref.get('url') else '')
        p = r.paragraph(text)
        props = ensure(p, 'w:pPr')
        ensure(props, 'w:ind', left='856', right='466', hanging='340')
        references.append(p)
    references += [r.paragraph('Documentación técnica consultada el 28 de noviembre de 2026.'),
                   r.paragraph('Herramientas y asistencia de inteligencia artificial', prototype=4, keep=True),
                   r.paragraph('Se utilizaron PHP 8.2, PDO MySQL, Apache, MySQL en Railway y MariaDB en XAMPP, HTML, CSS y formularios. Node.js ejecutó las pruebas HTTP y de integración escritas en JavaScript. Docker y GitHub permiten publicar el mismo código. Word y Python apoyaron la preparación y verificación del informe.'),
                   r.paragraph(s[12]['declaracion_ia'])]
    replacements[80] = references
    # Cada espacio se sustituye dentro de la copia; se preservan los saltos y el sectPr final.
    retained_headings = {14, 37, 52, 57, 61, 67, 73, 79}
    for index, source in enumerate(r.source):
        if index in replacements:
            position = r.body.index(source)
            r.body.remove(source)
            for offset, replacement in enumerate(replacements[index]):
                r.body.insert(position + offset, replacement)
        elif source.tag == q('w:sectPr'):
            continue
        elif index in retained_headings:
            props = ensure(source, 'w:pPr')
            ensure(props, 'w:keepNext')
        else:
            r.body.remove(source)
    r.save(destination, verified_pages)
    if sha256(reference.read_bytes()).hexdigest() != REFERENCE_SHA:
        raise ValueError('La referencia cambió durante la elaboración.')


if __name__ == '__main__':
    parser = ArgumentParser(description=__doc__)
    parser.add_argument('--plantilla', type=Path, required=True)
    parser.add_argument('--salida', type=Path, default=ROOT / 'output/unidad2/Informe_Unidad2_Garras_y_Huellas.docx')
    parser.add_argument('--paginas-verificadas', type=int, help='Actualizar el metadato Pages solo tras comprobarlo en Word.')
    arguments = parser.parse_args()
    if arguments.plantilla.resolve() == arguments.salida.resolve():
        parser.error('La salida debe ser distinta de la plantilla original.')
    build(arguments.plantilla, arguments.salida, arguments.paginas_verificadas)
