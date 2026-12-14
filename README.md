# Order Bundle

Order Bundle.

### Model

`src/Model` 下的抽象定义了订单条目与商品资源之间的契约，订单模块只依赖这些接口完成快照、库存与数量限制，具体实现由各应用提供。

- `OrderItemSubjectInterface`：订单条目对应的商品资源。`getSubjectIdentifier()` 返回资源唯一标识；`getSubjectSnapshot()` 返回下单时的数据快照，保证源数据（如价格、名称）变更后历史订单不受影响。
- `OrderItemSubjectSnapshot`：商品资源快照的不可变载体，承载订单条目需要冗余存储的标题、副标题、价格和图片。
- `StockableInterface`：库存契约。`availableStock()` 返回可售库存，下单时扣减、订单取消时归还（`decrementStock()` / `incrementStock()`，由 `OrderStockModifierListener` 触发）。
- `LimitableInterface`：数量限额契约，`getQuantityLimit()` 返回 `QuantityLimit` 或 `null`（不限）。
- `QuantityLimit`：限额值对象。`QuantityLimit::perItem()` 表示限额作用于单个订单行，由 `OrderItemType` 校验；`QuantityLimit::perGroup()` 表示限额作用于 `groupKey` 相同的订单行合计，由 `OrderType` 在校验整个条目集合时汇总校验。
