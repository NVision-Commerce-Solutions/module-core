<?php

declare(strict_types=1);

namespace Commerce365\Core\Block;

use Commerce365\Core\Service\SalesDocumentInterface;
use Magento\Framework\View\Element\Template;

class AbstractList extends Template
{
    protected const VIEW_URL = '';
    protected const URL = '';
    private const SEARCH_STRING_PARAM = 'searchString';
    private const MAX_PAGE_SIZE = 100;

    /**
     * @param $id
     * @return string
     */
    public function getViewUrl($id): string
    {
        return $this->getUrl(static::VIEW_URL, ['id' => $id]);
    }

    protected function processQuery(array $query): array
    {
        $query = $this->addPaginationToQuery($query);
        $query = $this->addSortingToQuery($query);

        return $this->addSearchToQuery($query);
    }

    public function getPage()
    {
        return max(1, (int) $this->getRequest()->getParam('page', 1));
    }

    public function getPageSize()
    {
        // Never sent by the storefront; bound it so a crafted URL cannot request huge pages from the ERP
        $pageSize = (int) $this->getRequest()->getParam('pageSize', SalesDocumentInterface::DEFAULT_PAGE_SIZE);

        return min(max(1, $pageSize), self::MAX_PAGE_SIZE);
    }

    public function getPreviousPageUrl(): string
    {
        $urlQuery = ['page' => $this->getPage() - 1];
        $urlQuery = $this->addSearchToQuery($urlQuery);
        $urlQuery = $this->addSortingToQuery($urlQuery);

        return $this->getUrl(static::URL, $urlQuery);
    }

    public function getNextPageUrl(): string
    {
        $urlQuery = ['page' => $this->getPage() + 1];
        $urlQuery = $this->addSearchToQuery($urlQuery);
        $urlQuery = $this->addSortingToQuery($urlQuery);

        return $this->getUrl(static::URL, $urlQuery);
    }

    /**
     * @param array $query
     * @return array
     */
    protected function addPaginationToQuery(array $query): array
    {
        $query['page'] = $this->getPage();
        $query['pageSize'] = $this->getPageSize();

        return $query;
    }

    public function getSearchString()
    {
        $searchString = $this->getRequest()->getParam(self::SEARCH_STRING_PARAM, '');

        return is_string($searchString) ? trim($searchString) : '';
    }

    /**
     * @param array $query
     * @return array
     */
    protected function addSearchToQuery(array $query): array
    {
        if ($this->getSearchString()) {
            $query[self::SEARCH_STRING_PARAM] = $this->getSearchString();
        }

        return $query;
    }

    /**
     * @return string
     */
    public function getFilterActionUrl(): string
    {
        return $this->getUrl(static::URL);
    }

    public function getSortColumn()
    {
        return $this->getRequest()->getParam('sortColumn');
    }

    public function getSortDirection()
    {
        return $this->getRequest()->getParam('sortDirection');
    }

    /**
     * @param array $query
     * @return array
     */
    protected function addSortingToQuery(array $query): array
    {
        $query['sortColumn'] = 'Document Date';
        $query['sortDirection'] = 'DESC';
        if ($this->getSortColumn() && $this->getSortDirection()) {
            $query['sortColumn'] = $this->getSortColumn();
            $query['sortDirection'] = $this->getSortDirection();
        }

        return $query;
    }

    public function getSortLink($column): string
    {
        $direction = 'ASC';
        if ($this->getSortColumn() === $column && $this->getSortDirection() === 'ASC') {
            $direction = 'DESC';
        }
        $urlQuery = ['sortDirection' => $direction, 'sortColumn' => $column];
        $urlQuery = $this->addSearchToQuery($urlQuery);

        return $this->getUrl(static::URL, $urlQuery);
    }

    public function getSortIcon($column): string
    {
        $sortColumn = $this->getSortColumn() ?? 'Document Date';

        if ($column !== $sortColumn) {
            return '';
        }

        return $this->getSortDirection() === 'ASC' ? '▼' : '▲';
    }

    public function isColumnExists($data, $columnName): bool
    {
        return isset($data[0][$columnName]);
    }
}
