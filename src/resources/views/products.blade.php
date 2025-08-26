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
        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#productModal">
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
                        <input type="hidden" id="productId">
                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" id="description"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Precio</label>
                            <input type="number" class="form-control" id="price" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stock</label>
                            <input type="number" class="form-control" id="stock" required>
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
    <script>
        $(document).ready(function() {
            // Token CSRF
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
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

            // Limpiar modal al abrirlo
            $('#productModal').on('show.bs.modal', function() {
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
                    },
                    error: function(xhr) {
                        const errors = xhr.responseJSON.errors;
                        alert('Error: ' + Object.values(errors).join('\n'));
                    }
                });
            });

            // Editar producto
            $(document).on('click', '.edit-product', function() {
                const id = $(this).data('id');

                console.log('data', $(this).data('id'));
                
                $.get(`/products/${id}`, function(product) {
                    $('#productId').val(product.id);
                    $('#name').val(product.name);
                    $('#description').val(product.description);
                    $('#price').val(product.price);
                    $('#stock').val(product.stock);
                    $('#productModal').modal('show');
                });
            });

            // Eliminar producto
            $(document).on('click', '.delete-product', function() {
                if (confirm('¿Estás seguro de que deseas eliminar este producto?')) {
                    const id = $(this).data('id');
                    $.ajax({
                        url: `/products/${id}`,
                        method: 'DELETE',
                        success: function() {
                            loadProducts();
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>
