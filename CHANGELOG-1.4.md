# 更新日志

## 1.4.0 (未发布)

### 新增

- `OrderRepository::prepareQuery()`，为订单列表声明 `items`、`adjustments` 的默认 eager 加载策略，避免分页后逐条查询明细

### 变更

- 订单列表接口改为向分页器传递 `Query`（而非 `QueryBuilder`），使 `prepareQuery()` 设置的加载策略生效

### 弃用

- `OrderRepository::createQueryBuilderFromDto()`，改用 `createQueryBuilderWithQueryDto()`，将在 2.0 移除
