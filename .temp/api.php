<?php

$rutasApi = [
    "GET" => [
        "api/consulta"                     => "ConsultaController@getConsultas",
        "api/consulta/{id}"                => "ConsultaController@getConsultas",
        "api/consultas"                    => "ConsultaController@getConsultas",
        "api/consultas/{id}"               => "ConsultaController@getConsultas",
        "api/consultas/detalle"            => "ConsultaController@obtenerConsulta",
        "api/consultas/detalle/{id}"       => "ConsultaController@obtenerConsulta",
        "api/consultas/reporte-morbilidad" => "ConsultaController@generarReporteMorbilidad",
        "api/consultas/patologias"         => "ConsultaController@buscarPatologia",
        "api/consultas/pacientes"          => "ConsultaController@buscarPaciente",
        "api/consultas/paciente/{cedula}"  => "ConsultaController@obtenerConsultasPaciente",
        "api/users/buscar/{id}"            => "UserController@buscarUsuario",
        "api/users/cedula"                 => "UserController@obtenerUsuario",
        "api/users/{id}"                   => "UserController@obtenerUsuario",
        "api/auth/{id}"                    => "UserController@verificarCedula",
        "api/condiciones/buscar"           => "ConsultaController@buscarCondicion",
        "api/condiciones/paciente/{cedula}"=> "ConsultaController@obtenerCondicionesPaciente",
        "api/pnfs"                         => "UserController@buscarPnfs",
        "api/nucleos/pnfs/{id}"            => "NucleoPnfController@obtenerPnfsPorNucleo"
    ],
    "POST" => [
        "api/auth/login"                   => "UserController@login",
        "api/users"                        => "UserController@registrarUsuario",
        "api/consulta"                     => "ConsultaController@registroConsulta",
        "api/consultas"                    => "ConsultaController@registroConsulta",
        "api/consultas/reporte-morbilidad" => "ConsultaController@generarReporteMorbilidad",
        "api/roles"                        => "UserController@registrarRol",
        "api/condiciones"                  => "CondicionController@registrarCondicion",
        "api/nucleos"                      => "NucleoPnfController@registrarNucleo",
        "api/pnfs"                         => "NucleoPnfController@registrarPnf",
        "api/ofertas"                      => "NucleoPnfController@registrarOferta"
    ],
    "PUT" => [
        "api/users"                        => "UserController@actualizarUsuario",
        "api/consulta"                     => "ConsultaController@actualizarConsulta",
        "api/consultas"                    => "ConsultaController@actualizarConsulta",
        "api/roles"                        => "UserController@actualizarRol",
        "api/roles/permisos"               => "UserController@guardarRolesPermisos",
        "api/configuracion"                => "UserController@guardarConfiguracion",
        "api/condiciones"                  => "CondicionController@actualizarCondicion",
        "api/nucleos"                      => "NucleoPnfController@actualizarNucleo",
        "api/pnfs"                         => "NucleoPnfController@actualizarPnf"
    ],
    "PATCH" => [
    ],
    "DELETE" => [
        "api/users/{id}"                   => "UserController@eliminarUsuario",
        "api/roles"                        => "UserController@eliminarRol",
        "api/condiciones"                  => "CondicionController@eliminarCondicion",
        "api/nucleos/{id}"                 => "NucleoPnfController@eliminarNucleo",
        "api/pnfs/{id}"                    => "NucleoPnfController@eliminarPnf",
        "api/ofertas"                      => "NucleoPnfController@eliminarOferta"
    ]
];

return $rutasApi;