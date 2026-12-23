<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Resource;

/**
 * Facturama calls on products.
 */
final class Products extends Resource
{
    /**
     * Obtiene el catálogo de productos y servicios paginado
     * (versión octubre de 2020, sucesón del original /product).
     *
     * @param  array{
     *     start?: int,
     *     length?: int,
     *     search?: string,
     *     orderBy?: string,
     *     orderAsc?: bool,
     *     draw?: int,
     * }  $options
     * Answers {recordsTotal, recordsFiltered, data} (the spec says a list).
     * orderAsc goes as "true" or "false" in the query.
     * @return array{recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>}
     */
    #[Endpoint('GET', '/products', 'Product_GetPaginated', query: ['start', 'length', 'search', 'orderBy', 'orderAsc', 'draw'])]
    public function paginate(array $options = []): array
    {
        $options = array_merge(['start' => 0, 'length' => 100, 'orderAsc' => true], $options);
        $options['orderAsc'] = $options['orderAsc'] ? 'true' : 'false';

        /** @var array{recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>} */
        return (array) $this->send(__FUNCTION__, options: $options)->json();
    }

    /**
     * Obtiene una lista de los Productos del Usuario filtrando por palabra clave.
     *
     * @param  string  $keyword  at least 4 characters
     * @return list<array<string, mixed>>
     */
    #[Endpoint('GET', '/Product', 'Product_GetByKeyword', query: ['keyword'])]
    public function search(string $keyword): array
    {
        /** @var list<array<string, mixed>> */
        return (array) $this->send(__FUNCTION__, options: ['keyword' => $keyword])->json();
    }

    /**
     * Agrega un Producto o servicio. Facturama answers 201 (the spec says 200).
     *
     * @param  array{
     *     Id?: string,
     *     Unit: string,
     *     UnitCode?: string,
     *     IdentificationNumber?: string,
     *     Name: string,
     *     Description: string,
     *     Price: float,
     *     CodeProdServ?: string,
     *     CodeProdServName?: string,
     *     CuentaPredial?: string,
     *     CuentasPredial?: list<mixed>,
     *     NumerosPedimento?: list<mixed>,
     *     Complement?: array<string, mixed>,
     *     Taxes?: list<mixed>,
     *     ObjetoImp?: string,
     * }  $product
     * @return array<string, mixed>
     */
    #[Endpoint('POST', '/Product', 'Product_Post', retry: false)]
    public function create(array $product): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, options: $product)->json();
    }

    /**
     * Obtiene un Producto según un Id. A deleted product is still found (200);
     * an unknown id is a 404, thrown as a ValidationException.
     *
     * @return array<string, mixed>
     */
    #[Endpoint('GET', '/Product/{id}', 'Product_Get')]
    public function find(string $id): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id])->json();
    }

    /**
     * Permite la Edición de Producto.
     *
     * @param  array{
     *     Id?: string,
     *     Unit: string,
     *     UnitCode?: string,
     *     IdentificationNumber?: string,
     *     Name: string,
     *     Description: string,
     *     Price: float,
     *     CodeProdServ?: string,
     *     CodeProdServName?: string,
     *     CuentaPredial?: string,
     *     CuentasPredial?: list<mixed>,
     *     NumerosPedimento?: list<mixed>,
     *     Complement?: array<string, mixed>,
     *     Taxes?: list<mixed>,
     *     ObjetoImp?: string,
     * }  $product
     */
    #[Endpoint('PUT', '/Product/{id}', 'Product_Put', retry: false)]
    public function update(string $id, array $product): void
    {
        $this->send(__FUNCTION__, ['id' => $id], $product);
    }

    /**
     * Elimina un Producto. Answers the deleted product (200).
     *
     * @return array<string, mixed>
     */
    #[Endpoint('DELETE', '/Product/{id}', 'Product_Delete', retry: false)]
    public function delete(string $id): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id])->json();
    }
}
