# 更新日志

## 1.3.0 (2026-12-22)

### 新增

- `Model\QuantityLimit` 值对象与 `Model\LimitableInterface`，支持按订单行（`perItem`）与按分组（`perGroup`）的数量限额
- 订单条目商品资源按分组聚合校验数量限额
- 缺货异常信息包含商品标题，并支持自定义 `Count`、`Unique` 校验消息（含中文翻译）
- 订单列表 `state` 筛选支持数组
- 订单编号路由支持 `-` 与 `_`
- 单元测试与 GitHub Actions 工作流

### 变更

- `Order`、`OrderItem`、`OrderAdjustment` 全部改为映射超类（`Abstract*`），由项目自行继承实现
- 3 个 `*_class` 配置项改为必填，并新增 `order_adjustment_class`
- `Model\OrderItemSubjectData` 更名为 `Model\OrderItemSubjectSnapshot`，并标记为 `final`
- `OrderItemSubjectInterface` 由 `createForOrderItem()` 拆分为 `getSubjectIdentifier()` 与 `getSubjectSnapshot()`
- 订单条目商品资源不再依赖 `ResourceInterface` / `ResourceTrait`
- 订单金额在 `preFlush` 时自动重算
- 库存扣减要求外层事务，并按确定性顺序加锁
- 分页参数显式传递给分页器
- 依赖 `siganushka/generic-bundle: ^1.3`、`siganushka/doctrine-contracts: ^1.3`，并显式依赖 `doctrine/doctrine-bundle`

### 移除

- `Entity\Order`、`Entity\OrderItem`、`Entity\OrderAdjustment`
- `Model\OrderItemSubjectData`

### 修复

- 缺货异常在控制器中未转换为 `409 Conflict`
- 订单超时处理抛出异常时被吞掉
- EntityManager 清空后待处理的超时消息未被清理
- 数量上限低于下限时未拦截
- `OrderItemSubjectType` 不支持标准 `EntityRepository` 的问题
- 工作流监听器在 Symfony 7.4 下的兼容性问题
- 混合配置（`true` 与数组并存）的解析
