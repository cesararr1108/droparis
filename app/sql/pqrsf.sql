/* =========================================================
   Modulo PQRSF (Peticiones, Quejas, Reclamos, Sugerencias, Felicitaciones)
   Base de datos de la aplicacion web (NO la de DMS).
   Los datos de cliente / factura se leen de DMS: $db_dms.dbo.terceros / documentos
   ========================================================= */

-- Areas que atienden las PQRSF
CREATE TABLE [dbo].[pqrsf_areas] (
  [codigo]             char(1)       COLLATE Modern_Spanish_CI_AS NOT NULL,
  [descripcion]        varchar(60)   COLLATE Modern_Spanish_CI_AS NOT NULL,
  [email_notificacion] varchar(250)  COLLATE Modern_Spanish_CI_AS NULL,  -- varios separados por ;
  [activo]             bit           DEFAULT 1 NOT NULL,
  PRIMARY KEY CLUSTERED ([codigo])
)
GO

INSERT INTO pqrsf_areas (codigo, descripcion) VALUES
 ('T','Gestión Tecnológica'),
 ('H','Gestión Humana'),
 ('V','Gestión Comercial'),
 ('M','Gestión de Mercadeo'),
 ('F','Gestión Financiera'),
 ('L','Gestión Logística')
GO

-- Usuarios (tabla usuarios) responsables de cada area. Rol 1 (admin) ve todo.
CREATE TABLE [dbo].[pqrsf_areas_usuarios] (
  [area]       char(1) COLLATE Modern_Spanish_CI_AS NOT NULL,
  [usuario_id] int     NOT NULL,
  PRIMARY KEY CLUSTERED ([area], [usuario_id]),
  FOREIGN KEY ([area])       REFERENCES [dbo].[pqrsf_areas]([codigo]),
  FOREIGN KEY ([usuario_id]) REFERENCES [dbo].[usuarios]([id])
)
GO

-- Encabezado de la PQRSF
CREATE TABLE [dbo].[pqrsf] (
  [id]                  int IDENTITY(1,1) NOT NULL,
  [radicado]            varchar(15)   COLLATE Modern_Spanish_CI_AS NULL,
  [tipo]                char(1)       COLLATE Modern_Spanish_CI_AS NOT NULL,   -- P,Q,R,S,F
  [novedad]             varchar(3)    COLLATE Modern_Spanish_CI_AS NOT NULL,   -- ver pqrsf_helpers.php
  [area]                char(1)       COLLATE Modern_Spanish_CI_AS NOT NULL,
  [empresa_id]          int           NULL,
  [bodega_id]           int           NULL,
  [tercero_id]          int           NOT NULL,
  [nit]                 varchar(20)   COLLATE Modern_Spanish_CI_AS NOT NULL,
  [cliente_nombre]      varchar(150)  COLLATE Modern_Spanish_CI_AS NULL,
  [vendedor_nit]        varchar(20)   COLLATE Modern_Spanish_CI_AS NULL,
  [vendedor_nombre]     varchar(150)  COLLATE Modern_Spanish_CI_AS NULL,
  [telefono]            varchar(20)   COLLATE Modern_Spanish_CI_AS NOT NULL,
  [email]               varchar(100)  COLLATE Modern_Spanish_CI_AS NULL,
  [factura_tipo]        varchar(5)    COLLATE Modern_Spanish_CI_AS NULL,
  [factura_numero]      int           NULL,
  [factura_valor]       decimal(18,2) NULL,
  [factura_iva]         decimal(18,2) NULL,
  [factura_descuento]   decimal(18,2) NULL,
  [factura_fecha]       datetime      NULL,
  [asunto]              varchar(150)  COLLATE Modern_Spanish_CI_AS NOT NULL,
  [mensaje]             varchar(4000) COLLATE Modern_Spanish_CI_AS NOT NULL,
  [adjunto_1]           varchar(120)  COLLATE Modern_Spanish_CI_AS NULL,
  [adjunto_2]           varchar(120)  COLLATE Modern_Spanish_CI_AS NULL,
  [estado]              char(1)       DEFAULT 'A' NOT NULL,                    -- A abierta, P en proceso, F finalizada
  [usuario_id]          int           NOT NULL,                                -- quien la radica
  [usuario_asignado_id] int           NULL,                                    -- empleado que la atiende
  [fecha_creacion]      datetime      DEFAULT getdate() NOT NULL,
  [fecha_primera_resp]  datetime      NULL,
  [fecha_cierre]        datetime      NULL,
  [usuario_cierre_id]   int           NULL,
  [ip]                  varchar(45)   NULL,
  PRIMARY KEY CLUSTERED ([id])
)
GO
CREATE NONCLUSTERED INDEX [pqrsf_idx_estado_area] ON [dbo].[pqrsf] ([estado], [area], [fecha_creacion])
GO
CREATE NONCLUSTERED INDEX [pqrsf_idx_tercero] ON [dbo].[pqrsf] ([tercero_id])
GO

-- Hilo de seguimiento: respuestas, notas internas y cambios de estado
CREATE TABLE [dbo].[pqrsf_seguimiento] (
  [id]              int IDENTITY(1,1) NOT NULL,
  [pqrsf_id]        int           NOT NULL,
  [usuario_id]      int           NOT NULL,
  [clase]           char(1)       NOT NULL,       -- R respuesta al cliente, N nota interna, E cambio de estado, C comentario del cliente
  [mensaje]         varchar(4000) COLLATE Modern_Spanish_CI_AS NULL,
  [estado_resultante] char(1)     NULL,
  [adjunto]         varchar(120)  COLLATE Modern_Spanish_CI_AS NULL,
  [fecha]           datetime      DEFAULT getdate() NOT NULL,
  PRIMARY KEY CLUSTERED ([id]),
  FOREIGN KEY ([pqrsf_id]) REFERENCES [dbo].[pqrsf]([id])
)
GO
CREATE NONCLUSTERED INDEX [pqrsf_seg_idx] ON [dbo].[pqrsf_seguimiento] ([pqrsf_id], [fecha])
GO

/* Si la tabla pqrsf ya estaba creada, ejecute solo esto: */
-- ALTER TABLE pqrsf ADD factura_iva decimal(18,2) NULL, factura_descuento decimal(18,2) NULL, factura_fecha datetime NULL
-- GO
