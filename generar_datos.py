#!/usr/bin/env python3
"""Genera datos de DEMOSTRACIÓN, nunca procedentes de pacientes reales."""
import csv, random, pathlib, datetime
r=random.Random(24062026)
root=pathlib.Path(__file__).resolve().parent
out=root/'datos_powerbi'
out.mkdir(exist_ok=True)

def wcsv(name,fields,rows):
    with (out/name).open('w',encoding='utf-8-sig',newline='') as f:
        cw=csv.DictWriter(f,fieldnames=fields);cw.writeheader();cw.writerows(rows)

def q(s):
    if s is None:return 'NULL'
    if isinstance(s,(int,float)):return str(s)
    return "'"+str(s).replace('\\','\\\\').replace("'","''")+"'"

def ins(t, cols, rows):
    if not rows: return ''
    pieces=[]
    for row in rows:
        pieces.append('('+','.join(q(row[c]) for c in cols)+')')
    return f"INSERT INTO `{t}` ("+', '.join('`'+c+'`' for c in cols)+') VALUES\n'+',\n'.join(pieces)+';\n\n'

first=['Andrea','Carmen','David','Patricia','Luis','María','Daniel','Verónica','Santiago','Gabriela','Miguel','Rosa','Adrián','Teresa','Luis','Elena','José','Carolina','Fernando','Paola','Roberto','Nadia','Ricardo','Julia','Felipe','Sandra','Eduardo','Daniela','Diego','Ruth','Kevin','Diana','Marco','Valentina','Antonio','Michelle','Bruno','Silvia','Javier','Alejandra','Pablo','Norma']
last=['Pérez','Andrade','Mora','Vera','Zambrano','Aguilar','Ramírez','Cedeño','González','Sánchez','López','Morales','Reyes','Rivas','Gómez','Soto','Vélez','Ortega','Delgado','Torres','Navarro']
names=['Luna','Max','Milo','Nala','Kira','Simba','Coco','Toby','Lola','Rocky','Maya','Zeus','Bella','Canela','Mimi','Pecas','Leo','Sasha','Tom','Firulais','Bruno','Chispa','Kiara','Pelusa','Doki','Nina','Blanca','Rex']
razas={'Perro':['Mestizo','Labrador','Poodle','Beagle','Schnauzer','Golden retriever'], 'Gato':['Mestizo','Siamés','Persa','Europeo de pelo corto'], 'Conejo':['Enano','Mestizo'],'Ave':['Periquito','Canario']}
motivos=['Consulta general','Vacunación','Desparasitación','Control médico','Revisión dermatológica','Evaluación dental','Chequeo preventivo','Dolor o malestar']
diagnosticos=['Paciente estable','Cuadro gastrointestinal leve','Dermatitis leve','Control preventivo sin novedades','Otitis externa','Necesita seguimiento nutricional','Revisión postratamiento']
tratamientos=['Recomendaciones preventivas','Tratamiento sintomático indicado','Control en 15 días','Plan antiparasitario','Limpieza y seguimiento','Orientación nutricional','Examen clínico de control']
roles=[{'id_rol':1,'nombre':'Administrador','descripcion':'Acceso completo'}, {'id_rol':2,'nombre':'Veterinario','descripcion':'Atención médica y consulta'}, {'id_rol':3,'nombre':'Recepcionista','descripcion':'Registro de citas y pacientes'}]
HASH=''
users=[
 {'id_usuario':1,'id_rol':1,'nombre':'Administrador Demo','correo':'admin@garrasyhuellas.local','password_hash':HASH,'activo':1},
 {'id_usuario':2,'id_rol':2,'nombre':'Veterinaria Demo','correo':'vet@garrasyhuellas.local','password_hash':HASH,'activo':1},
 {'id_usuario':3,'id_rol':3,'nombre':'Recepción Demo','correo':'recepcion@garrasyhuellas.local','password_hash':HASH,'activo':1},
 {'id_usuario':4,'id_rol':2,'nombre':'Veterinario Turno B','correo':'vet2@garrasyhuellas.local','password_hash':HASH,'activo':1}]
clients=[]
for i in range(1,43):
    d=datetime.date(2025,10,1)+datetime.timedelta(days=r.randint(0,360))
    clients.append({'id_cliente':i,'nombre':f'{first[i-1]} {last[(i*7)%len(last)]}', 'telefono':f'099{7000000+i:07d}','correo':f'cliente{i:03d}@example.invalid','direccion':'Quito (dato simulado)','fecha_registro':str(d), 'activo':1})
pets=[]
for i in range(1,69):
    especie=r.choices(list(razas),weights=[.57,.33,.07,.03])[0]
    bday=datetime.date(2014,1,1)+datetime.timedelta(days=r.randint(0,4200))
    pets.append({'id_mascota':i,'id_cliente':(i*17%42)+1,'nombre':names[(i*11)%len(names)],'especie':especie,'raza':r.choice(razas[especie]),'sexo':r.choice(['Macho','Hembra']),'fecha_nacimiento':str(bday),'activo':1})
start=datetime.date(2026,1,3)
days=[start+datetime.timedelta(days=r.randint(0,300)) for _ in range(130)]
days.sort()
status=['Atendida']*78+['Confirmada']*20+['Pendiente']*10+['Cancelada']*14+['No asistió']*8
r.shuffle(status)
# Citas futuras próximas para que aparezca vista de próximas (a partir de 2026-11-07)
for i in range(10): days[-1-i]=datetime.date(2026,11,8)+datetime.timedelta(days=i)
citas=[]
for i,(dia,estado) in enumerate(zip(days,status),1):
    if dia>=datetime.date(2026,11,8): estado='Confirmada' if i%2 else 'Pendiente'
    vc=2 if i%2 else 4
    fecha=f'{dia} {8+(i*5%9):02d}:{(i*15%60):02d}:00'
    citas.append({'id_cita':i,'id_mascota':1+(i*23%68),'id_veterinario':vc,'fecha_cita':fecha,'motivo':motivos[i%len(motivos)],'estado':estado,'observaciones':'Registro simulado','creado_en':f'{dia} 07:00:00'})
hist=[]
for c in citas:
    if c['estado']!='Atendida':continue
    hid=len(hist)+1
    hist.append({'id_historial':hid,'id_mascota':c['id_mascota'],'id_cita':c['id_cita'],'id_veterinario':c['id_veterinario'],'fecha_atencion':c['fecha_cita'][:10], 'peso_kg':round(r.uniform(1.2,28),1),'diagnostico':diagnosticos[hid%len(diagnosticos)],'tratamiento':tratamientos[(hid*3)%len(tratamientos)],'observaciones':'Atención de demostración; sin paciente real'})
# Exportación anonimizada: columnas de negocio sin datos personales
wcsv('roles.csv',['id_rol','nombre'],[{k:v for k,v in z.items() if k in ('id_rol','nombre')} for z in roles])
wcsv('usuarios.csv',['id_usuario','id_rol','codigo_profesional','activo'],[{'id_usuario':u['id_usuario'],'id_rol':u['id_rol'],'codigo_profesional':f'PERSONAL-{u["id_usuario"]:03d}','activo':u['activo']} for u in users])
wcsv('clientes.csv',['id_cliente','codigo_cliente','fecha_registro','activo'],[{'id_cliente':c['id_cliente'],'codigo_cliente':f'CLI-{c["id_cliente"]:04d}','fecha_registro':c['fecha_registro'],'activo':c['activo']} for c in clients])
wcsv('mascotas.csv',['id_mascota','id_cliente','codigo_mascota','especie','raza','sexo','fecha_nacimiento','activo'],[{**{k:v for k,v in x.items() if k!='nombre'},'codigo_mascota':f'M-{x["id_mascota"]:04d}'} for x in pets])
wcsv('citas.csv',['id_cita','id_mascota','id_veterinario','fecha_cita','motivo','estado','creado_en'],[{k:v for k,v in x.items() if k not in ('observaciones',)} for x in citas])
wcsv('atenciones.csv',['id_atencion','id_mascota','id_cita','id_veterinario','fecha_atencion'],[{'id_atencion':x['id_historial'],'id_mascota':x['id_mascota'],'id_cita':x['id_cita'],'id_veterinario':x['id_veterinario'],'fecha_atencion':x['fecha_atencion']} for x in hist])
# Definición de base de datos relacional MySQL 8
schema='''-- Clínica Veterinaria Garras y Huellas - DEMOSTRACIÓN ACADÉMICA
-- TODOS los registros de prueba son simulados, no representan personas o mascotas reales.
-- Importar con phpMyAdmin. Se crean tablas, relaciones y cuentas DEMO.
CREATE DATABASE IF NOT EXISTS garras_huellas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE garras_huellas;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS historial_clinico;
DROP TABLE IF EXISTS citas;
DROP TABLE IF EXISTS mascotas;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
 id_rol INT PRIMARY KEY AUTO_INCREMENT,
 nombre VARCHAR(50) NOT NULL UNIQUE,
 descripcion VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE usuarios (
 id_usuario INT PRIMARY KEY AUTO_INCREMENT,
 id_rol INT NOT NULL,
 nombre VARCHAR(100) NOT NULL,
 correo VARCHAR(150) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB;

CREATE TABLE clientes (
 id_cliente INT PRIMARY KEY AUTO_INCREMENT,
 nombre VARCHAR(120) NOT NULL,
 telefono VARCHAR(30) DEFAULT NULL,
 correo VARCHAR(150) DEFAULT NULL,
 direccion VARCHAR(255) DEFAULT NULL,
 fecha_registro DATE NOT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE mascotas (
 id_mascota INT PRIMARY KEY AUTO_INCREMENT,
 id_cliente INT NOT NULL,
 nombre VARCHAR(100) NOT NULL,
 especie VARCHAR(40) NOT NULL,
 raza VARCHAR(70) DEFAULT NULL,
 sexo VARCHAR(15) NOT NULL,
 fecha_nacimiento DATE DEFAULT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 INDEX idx_mascotas_cliente (id_cliente),
 CONSTRAINT fk_mascota_cliente FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
) ENGINE=InnoDB;

CREATE TABLE citas (
 id_cita INT PRIMARY KEY AUTO_INCREMENT,
 id_mascota INT NOT NULL,
 id_veterinario INT NOT NULL,
 fecha_cita DATETIME NOT NULL,
 motivo VARCHAR(255) NOT NULL,
 estado VARCHAR(25) NOT NULL DEFAULT 'Pendiente',
 observaciones TEXT DEFAULT NULL,
 creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_citas_fecha (fecha_cita),
 INDEX idx_citas_estado (estado),
 CONSTRAINT fk_cita_mascota FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
 CONSTRAINT fk_cita_veterinario FOREIGN KEY (id_veterinario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE historial_clinico (
 id_historial INT PRIMARY KEY AUTO_INCREMENT,
 id_mascota INT NOT NULL,
 id_cita INT DEFAULT NULL,
 id_veterinario INT NOT NULL,
 fecha_atencion DATE NOT NULL,
 peso_kg DECIMAL(6,2) DEFAULT NULL,
 diagnostico TEXT NOT NULL,
 tratamiento TEXT NOT NULL,
 observaciones TEXT DEFAULT NULL,
 INDEX idx_hist_mascota (id_mascota),
 CONSTRAINT fk_hist_mascota FOREIGN KEY (id_mascota) REFERENCES mascotas(id_mascota),
 CONSTRAINT fk_hist_cita FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE SET NULL,
 CONSTRAINT fk_hist_usuario FOREIGN KEY (id_veterinario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

'''
for name,cols,rows in [
 ('roles',['id_rol','nombre','descripcion'],roles),
 ('usuarios',['id_usuario','id_rol','nombre','correo','password_hash','activo'],users),
 ('clientes',['id_cliente','nombre','telefono','correo','direccion','fecha_registro','activo'],clients),
 ('mascotas',['id_mascota','id_cliente','nombre','especie','raza','sexo','fecha_nacimiento','activo'],pets),
 ('citas',['id_cita','id_mascota','id_veterinario','fecha_cita','motivo','estado','observaciones','creado_en'],citas),
 ('historial_clinico',['id_historial','id_mascota','id_cita','id_veterinario','fecha_atencion','peso_kg','diagnostico','tratamiento','observaciones'],hist)]:
    schema+=ins(name,cols,rows)
(root/'sql'/'garras_huellas.sql').write_text(schema,encoding='utf-8')
(out/'LEEME_DATOS_SIMULADOS.txt').write_text('DATOS SIMULADOS PARA FINES ACADÉMICOS.\nEstos registros fueron generados programáticamente y NO proceden de pacientes o propietarios reales.\nClientes: '+str(len(clients))+'; Mascotas: '+str(len(pets))+'; Citas: '+str(len(citas))+'; Historiales: '+str(len(hist))+'.\nSe excluyeron datos identificables y el contenido clínico (diagnóstico y tratamiento).\nNo presentar resultados como resultados históricos reales de la clínica.\n',encoding='utf-8')
print('creados',len(clients),len(pets),len(citas),len(hist))
