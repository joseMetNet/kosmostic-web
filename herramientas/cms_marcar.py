#!/usr/bin/env python3
"""Marca los textos, fotos y enlaces editables de index.html con data-k="kN"
y genera privado/campos.json, la lista que usa el panel administrador.

Se puede correr las veces que haga falta: conserva las marcas que ya existen
y solo numera lo nuevo. Correr después de cada cambio a index.html:
    python3 herramientas/cms_marcar.py
"""
import html
import json
import re
import sys
from html.parser import HTMLParser
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
HTML = RAIZ / 'index.html'
I18N = RAIZ / 'i18n.js'
SALIDA = RAIZ / 'privado' / 'campos.json'

VACIOS = {'img', 'br', 'input', 'meta', 'link', 'source', 'hr', 'wbr', 'area', 'col', 'embed', 'track', 'param'}
EN_LINEA = {'em', 'b', 'strong', 'br'}           # formato que se permite dentro de un texto editable
TEXTO = {'h1', 'h2', 'h3', 'h4', 'p', 'span', 'b', 'strong', 'em', 'small', 'li', 'a', 'figcaption',
         'blockquote', 'dt', 'dd', 'label', 'div', 'td', 'th'}
SALTAR = {'script', 'style', 'svg', 'canvas', 'noscript', 'select', 'option', 'textarea', 'button', 'title', 'iframe', 'video', 'template'}

SECCIONES = {
    'hdr': 'Encabezado y menú', 'inicio': 'Portada (globo)', 'video': 'Video institucional', 'hdlg': 'Aviso de datos personales',
    'servicios': 'Servicios e industrias', 'pasos': 'Cómo empezar', 'nosotros': 'Misión, visión y propósito',
    'valor': 'Propuesta de valor', 'equipo': 'Equipo', 'opiniones': 'Opiniones, respaldo y eventos', 'faq': 'Preguntas frecuentes',
    'clientes': 'Zona de clientes', 'pagos': 'Medios de pago', 'contacto': 'Contacto', 'pie': 'Pie de página', 'otros': 'Botón de WhatsApp y otros',
}
ETIQUETAS = {'h1': 'Título principal', 'h2': 'Título', 'h3': 'Subtítulo', 'h4': 'Subtítulo', 'p': 'Párrafo', 'li': 'Elemento de lista',
             'blockquote': 'Testimonio', 'figcaption': 'Pie de foto', 'small': 'Texto pequeño', 'label': 'Texto', 'dt': 'Dato', 'dd': 'Valor'}


class Nodo:
    def __init__(self, tag, attrs, ini, fin_ini, padre):
        self.tag, self.attrs, self.ini, self.fin_ini, self.padre = tag, dict(attrs), ini, fin_ini, padre
        self.hijos, self.texto, self.candidatos, self.ok = [], '', [], False
        self.texto_total, self.ok_linea = '', False
        clases = (self.attrs.get('class') or '').split()
        self.saltar = (tag in SALTAR or (padre is not None and padre.saltar) or 'fb' in clases
                       or 'data-noi18n' in self.attrs or 'data-i' in self.attrs or self.attrs.get('aria-hidden') == 'true')
        self.sec = padre.sec if padre else 'otros'
        ident = self.attrs.get('id')
        if tag == 'footer':
            self.sec = 'pie'
        elif 'nos-val' in clases:
            self.sec = 'valor'
        elif ident in SECCIONES:
            self.sec = ident


class Lector(HTMLParser):
    def __init__(self, fuente):
        super().__init__(convert_charrefs=False)
        self.fuente = fuente
        self.lineas = [0]
        for m in re.finditer('\n', fuente):
            self.lineas.append(m.end())
        self.pila = []
        self.textos, self.enlaces, self.imagenes = [], [], []
        self.en_body = False

    def pos(self):
        l, c = self.getpos()
        return self.lineas[l - 1] + c

    def handle_starttag(self, tag, attrs):
        if tag == 'body':
            self.en_body = True
            return
        if not self.en_body:
            return
        ini = self.pos()
        crudo = self.get_starttag_text()
        padre = self.pila[-1] if self.pila else None
        n = Nodo(tag, attrs, ini, ini + len(crudo), padre)
        if padre:
            padre.hijos.append(n)
        if tag == 'img' and not n.saltar and n.attrs.get('src'):
            self.imagenes.append(n)
        if tag == 'a' and not n.saltar and n.attrs.get('href') and not n.attrs['href'].startswith('#'):
            self.enlaces.append(n)
        if tag not in VACIOS:
            self.pila.append(n)

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)

    def handle_endtag(self, tag):
        if not self.en_body or tag in VACIOS:
            return
        while self.pila:
            n = self.pila.pop()
            self.cerrar(n)
            if n.tag == tag:
                break

    def handle_data(self, d):
        if self.pila:
            self.pila[-1].texto += d

    def handle_entityref(self, name):
        self.handle_data('&%s;' % name)

    def handle_charref(self, name):
        self.handle_data('&#%s;' % name)

    def cerrar(self, n):
        todo_en_linea = all(h.ok_linea for h in n.hijos)
        texto_total = html.unescape(n.texto + ''.join(h.texto_total for h in n.hijos))
        n.texto_total = texto_total
        n.ok_linea = n.tag in EN_LINEA and not n.attrs and todo_en_linea
        es_cand = (not n.saltar and n.tag in TEXTO and todo_en_linea and re.search(r'[0-9A-Za-zÁÉÍÓÚÑáéíóúñ]', texto_total))
        if es_cand:
            n.ok = True
            n.candidatos = [n]
        else:
            for h in n.hijos:
                n.candidatos.extend(h.candidatos)
        if n.padre is None:
            self.textos.extend(n.candidatos)


def a_marcas(inner):
    """HTML interno (solo em/b/strong/br) a texto con marcas: **negrita**, *cursiva*, salto de línea."""
    s = re.sub(r'\s*<br\s*/?>\s*', '\n', inner)
    s = re.sub(r'</?(b|strong)>', '**', s)
    s = re.sub(r'</?em>', '*', s)
    s = html.unescape(s)
    return re.sub(r'[ \t\r]*\n[ \t\r]*', '\n', re.sub(r'[ \t\r]+', ' ', s)).strip()


def segmentos(marcado):
    return [x for x in (p.strip() for p in re.split(r'\*\*|\*|\n', marcado)) if x]


def main():
    fuente = HTML.read_text(encoding='utf-8')
    s = I18N.read_text(encoding='utf-8')
    i = s.index('var EN=') + 7
    EN = json.loads(s[i:s.index('};', i) + 1])
    norm = lambda t: re.sub(r'\s+', ' ', t).strip()

    lector = Lector(fuente)
    lector.feed(fuente)
    lector.close()
    while lector.pila:
        lector.cerrar(lector.pila.pop())

    usados = {int(m) for m in re.findall(r'data-k="k(\d+)"', fuente)}
    sig = [max(usados, default=0) + 1]
    inserciones = []          # (posición, texto)
    claves = {}               # id(nodo) -> clave
    por_src = {}              # fotos repetidas (carrusel de logos) comparten clave

    def clave_de(n, src_compartido=None):
        if id(n) in claves:
            return claves[id(n)]
        k = n.attrs.get('data-k')
        if not k and src_compartido and src_compartido in por_src:
            k = por_src[src_compartido]
            inserciones.append((n.fin_ini - (2 if lector.fuente[n.fin_ini - 2] == '/' else 1), ' data-k="%s"' % k))
        elif not k:
            k = 'k%d' % sig[0]
            sig[0] += 1
            fin = n.fin_ini - (2 if lector.fuente[n.fin_ini - 2] == '/' else 1)
            inserciones.append((fin, ' data-k="%s"' % k))
        claves[id(n)] = k
        if src_compartido:
            por_src.setdefault(src_compartido, k)
        return k

    campos = {}
    orden = []
    todos = [('texto', n) for n in lector.textos] + [('href', n) for n in lector.enlaces] + [('src', n) for n in lector.imagenes]
    todos.sort(key=lambda t: t[1].ini)
    for campo, n in todos:
        en_mq = False
        p = n.padre
        while p:
            if 'lmq-t' in (p.attrs.get('class') or '').split():
                en_mq = True
                break
            p = p.padre
        k = clave_de(n, n.attrs.get('src') if (campo == 'src' and en_mq) else None)
        if k in campos and campo in campos[k]['campos']:
            continue
        c = campos.setdefault(k, {'clave': k, 'tag': n.tag, 'sec': n.sec, 'campos': {}})
        if k not in orden:
            orden.append(k)
        if campo == 'texto':
            # encuentra el cierre del elemento (no lleva el mismo tag dentro)
            fin = fuente.index('</%s>' % n.tag, n.fin_ini)
            inner = fuente[n.fin_ini:fin]
            es = a_marcas(inner)
            en_seg = [EN.get(norm(x), x) for x in segmentos(es)]
            # arma el inglés con las mismas marcas
            partes = re.split(r'(\*\*|\*|\n)', es)
            j, en = 0, ''
            for pz in partes:
                if pz in ('**', '*', '\n'):
                    en += pz
                elif pz.strip():
                    pre, post = pz[:len(pz) - len(pz.lstrip())], pz[len(pz.rstrip()):]
                    en += pre + en_seg[j] + post
                    j += 1
                else:
                    en += pz
            c['campos']['texto'] = {'es': es, 'en': en if en != es else '', 'negrita': 'strong' if '<strong>' in inner else 'b'}
        elif campo == 'href':
            c['campos']['href'] = {'es': html.unescape(n.attrs['href'])}
            if n.attrs.get('aria-label'):
                c['campos']['aria'] = {'es': n.attrs['aria-label'], 'en': EN.get(norm(n.attrs['aria-label']), '')}
        else:
            c['campos']['src'] = {'es': n.attrs['src']}
            c['campos']['alt'] = {'es': n.attrs.get('alt', ''), 'en': EN.get(norm(n.attrs.get('alt', '')), '')}
            c['ancho'] = n.attrs.get('width')
            c['alto'] = n.attrs.get('height')
        if campo != 'src' or 'etiqueta' not in c:
            cls = (n.attrs.get('class') or '').split()
            if campo == 'src':
                c['etiqueta'] = 'Foto' if not en_mq and 'logo' not in n.attrs['src'] else 'Logo'
            elif n.tag == 'a':
                c['etiqueta'] = 'Botón o enlace'
            elif 'kick' in cls:
                c['etiqueta'] = 'Antetítulo'
            else:
                c['etiqueta'] = ETIQUETAS.get(n.tag, 'Texto')

    for pos, txt in sorted(inserciones, reverse=True):
        fuente = fuente[:pos] + txt + fuente[pos:]
    HTML.write_text(fuente, encoding='utf-8')

    secs = []
    for k in orden:
        sec = campos[k]['sec']
        if sec not in secs:
            secs.append(sec)
    salida = {'secciones': [{'id': s_, 'nombre': SECCIONES.get(s_, s_), 'claves': [k for k in orden if campos[k]['sec'] == s_]} for s_ in secs],
              'campos': campos}
    SALIDA.parent.mkdir(exist_ok=True)
    SALIDA.write_text(json.dumps(salida, ensure_ascii=False, indent=1), encoding='utf-8')
    nt = sum('texto' in c['campos'] for c in campos.values())
    ni = sum('src' in c['campos'] for c in campos.values())
    nl = sum('href' in c['campos'] for c in campos.values())
    print(f'{len(inserciones)} marcas nuevas · {nt} textos, {ni} fotos, {nl} enlaces en {len(secs)} secciones', file=sys.stderr)


if __name__ == '__main__':
    main()
