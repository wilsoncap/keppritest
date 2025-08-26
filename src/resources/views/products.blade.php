<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1>Gestión de Productos</h1>
        
        <!-- Botón para agregar producto -->
        <button class="btn btn-primary mb-3 add-product" data-bs-toggle="modal" data-bs-target="#productModal">
            Agregar Producto
        </button>

        <!-- Tabla de productos -->
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="productsTable">
            </tbody>
        </table>
    </div>

    <!-- Spinner global -->
    <div id="spinner" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
        <div class="position-absolute top-50 start-50 translate-middle">
            <div class="spinner-border text-light" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Cargando...</span>
            </div>
        </div>
    </div>

    <!-- Modal para agregar/editar producto -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="productForm">
                        <div class="alert alert-danger" style="display: none;" id="errorMessages"></div>
                        <input type="hidden" id="productId">
                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="name" required>
                            <div class="invalid-feedback" id="nameError"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" id="description"></textarea>
                            <div class="invalid-feedback" id="descriptionError"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Precio</label>
                            <input type="number" class="form-control" id="price" step="0.01" required>
                            <div class="invalid-feedback" id="priceError"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stock</label>
                            <input type="number" class="form-control" id="stock" required>
                            <div class="invalid-feedback" id="stockError"></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" id="saveProduct">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            // Token CSRF
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Funciones para el spinner
            function showSpinner() {
                $('#spinner').fadeIn(200);
            }

            function hideSpinner() {
                $('#spinner').fadeOut(200);
            }

            // Interceptar todas las llamadas AJAX
            $(document).ajaxStart(function() {
                showSpinner();
            }).ajaxStop(function() {
                hideSpinner();
            });

            // Función para limpiar errores
            function clearErrors() {
                // Ocultar mensajes de error
                $('.invalid-feedback').hide();
                $('.alert-danger').hide();
                // Remover clase de error de los inputs
                $('.is-invalid').removeClass('is-invalid');
            }

            // Limpiar errores cuando se cierra el modal
            $('#productModal').on('hidden.bs.modal', function () {
                clearErrors();
            });

            // Limpiar error de campo individual al escribir
            $('#productForm input, #productForm textarea').on('input', function() {
                $(this).removeClass('is-invalid');
                $(`#${this.id}Error`).hide();
                // Si no hay más campos con error, ocultar mensaje general
                if ($('.is-invalid').length === 0) {
                    $('#errorMessages').hide();
                }
            });

            // Cargar productos
            function loadProducts() {
                $.get('/products', function(products) {
                    let html = '';
                    products.forEach(product => {
                        html += `
                            <tr>
                                <td>${product.id}</td>
                                <td>${product.name}</td>
                                <td>${product.description || ''}</td>
                                <td>$${product.price}</td>
                                <td>${product.stock}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning edit-product" data-id="${product.id}">Editar</button>
                                    <button class="btn btn-sm btn-danger delete-product" data-id="${product.id}">Eliminar</button>
                                </td>
                            </tr>
                        `;
                    });
                    $('#productsTable').html(html);
                });
            }

            // Cargar productos al inicio
            loadProducts();

            // Limpiar modal solo cuando se agrega un nuevo producto
            $('.add-product').click(function() {
                $('#productForm')[0].reset();
                $('#productId').val('');
            });

            // Guardar producto
            $('#saveProduct').click(function() {
                const productId = $('#productId').val();
                const data = {
                    name: $('#name').val(),
                    description: $('#description').val(),
                    price: $('#price').val(),
                    stock: $('#stock').val()
                };

                const url = productId ? `/products/${productId}` : '/products';
                const method = productId ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: data,
                    success: function() {
                        $('#productModal').modal('hide');
                        loadProducts();
                        Swal.fire({
                            icon: 'success',
                            title: productId ? 'Producto actualizado' : 'Producto creado',
                            text: productId ? 'El producto se ha actualizado correctamente' : 'El producto se ha creado correctamente',
                            showConfirmButton: false,
                            timer: 1500
                        });
                    },
                    error: function(xhr) {
                        // Limpiar errores anteriores
                        clearErrors();
                        
                        const errors = xhr.responseJSON.errors;
                        if (errors) {
                            // Mostrar errores en cada campo
                            Object.keys(errors).forEach(field => {
                                const errorMessage = errors[field][0];
                                const input = $(`#${field}`);
                                const errorDiv = $(`#${field}Error`);
                                
                                input.addClass('is-invalid');
                                errorDiv.text(errorMessage).show();
                            });

                            // Mostrar mensaje general de error con SweetAlert2
                            const errorMessages = Object.values(errors).flat();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de validación',
                                html: errorMessages.join('<br>'),
                                confirmButtonText: 'Entendido'
                            });
                        }
                    }
                });
            });

            // Editar producto
            $(document).on('click', '.edit-product', function() {
                const id = $(this).data('id');
                console.log('ID del producto a editar:', id);
                
                $.get(`/products/${id}`, function(product) {
                    console.log('Datos recibidos del servidor:', product);
                    
                    // Verificar que los datos lleguen correctamente
                    if (!product) {
                        console.error('No se recibieron datos del producto');
                        return;
                    }

                    // Asignar valores y verificar cada asignación
                    $('#productId').val(product.id);
                    console.log('ID asignado:', $('#productId').val());
                    
                    $('#name').val(product.name);
                    console.log('Nombre asignado:', $('#name').val());
                    
                    $('#description').val(product.description);
                    console.log('Descripción asignada:', $('#description').val());
                    
                    $('#price').val(product.price);
                    console.log('Precio asignado:', $('#price').val());
                    
                    $('#stock').val(product.stock);
                    console.log('Stock asignado:', $('#stock').val());

                    // Abrir el modal después de asignar los valores
                    $('#productModal').modal('show');
                }).fail(function(error) {
                    console.error('Error al obtener el producto:', error);
                    alert('Error al obtener los datos del producto');
                });
            });

            // Eliminar producto
            $(document).on('click', '.delete-product', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Esta acción no se puede deshacer",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `/products/${id}`,
                            method: 'DELETE',
                            success: function() {
                                loadProducts();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Eliminado',
                                    text: 'El producto ha sido eliminado correctamente',
                                    showConfirmButton: false,
                                    timer: 1500
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>
