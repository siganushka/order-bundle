# Order Bundle

Order Bundle.

### Model

`src/Model` 下的抽象定义了订单条目与商品资源之间的契约，订单模块只依赖这些接口完成快照、库存与数量限制，具体实现由各应用提供。

- `OrderItemSubjectInterface`：订单条目对应的商品资源。`getSubjectIdentifier()` 返回资源唯一标识；`getSubjectSnapshot()` 返回下单时的数据快照，保证源数据（如价格、名称）变更后历史订单不受影响。
- `OrderItemSubjectSnapshot`：商品资源快照的不可变载体，承载订单条目需要冗余存储的标题、副标题、价格和图片。
- `StockableInterface`：库存契约。`availableStock()` 返回可售库存，下单时扣减、订单取消时归还（`decrementStock()` / `incrementStock()`，由 `OrderStockModifierListener` 触发）。
- `LimitableInterface`：数量限制契约，提供 `getMinQuantity()` / `getMaxQuantity()`（起订量与限购量，返回 `null` 表示不限）。默认按订单条目逐行校验，单独使用 `OrderItemType`（如购物车）时生效。
- `LimitableGroupingInterface`：继承 `LimitableInterface`，额外提供 `getGroupingKey()`，表示限制按分组汇总后校验。共享同一 key 的多个条目（如同一商品的不同规格）会跳过逐行校验，在 `OrderType` 提交时按合计数量校验上下限。
