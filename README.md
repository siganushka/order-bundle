# Order Bundle

订单模块组件：订单、订单条目与订单调整实体，基于 Symfony Workflow 的状态流转，库存扣减与数量限额校验，以及一组可选的 CRUD 接口。

### 安装

```bash
$ composer require siganushka/order-bundle
```

### 配置

```yaml
# ./config/packages/siganushka_order.yaml

siganushka_order:
    order_class: App\Entity\Order
    order_item_class: App\Entity\OrderItem
    order_adjustment_class: App\Entity\OrderAdjustment

    # 可选配置（默认值见括号）
    # order_number_generator: Siganushka\OrderBundle\Generator\OrderNumberGenerator
    # order_stock_modifier: Siganushka\OrderBundle\Stock\OrderStockModifier
    # order_item_subject_type: Siganushka\OrderBundle\Form\Type\OrderItemSubjectType
    # order_expire_transport: null（配置后由 Messenger 异步处理超时取消）
    # order_expire_seconds: 3600
```

三个 `*_class` 均为必填，且必须分别继承对应的抽象实体：

| 配置项                  | 抽象实体                            |
| ----------------------- | ----------------------------------- |
| `order_class`           | `Entity\AbstractOrder`              |
| `order_item_class`      | `Entity\AbstractOrderItem`          |
| `order_adjustment_class`| `Entity\AbstractOrderAdjustment`    |

`order_item_subject_type` 用于订单条目表单（默认 `OrderItemSubjectType`），可替换为 `symfony/ux-autocomplete` 提供的自动完成表单类型。

### 订单条目商品资源

订单条目通过 `Model\OrderItemSubjectInterface` 关联商品资源，该关联以接口映射，需要为接口指定**具体的 Doctrine 实体**：

```yaml
# ./config/packages/doctrine.yaml

doctrine:
    orm:
        resolve_target_entities:
            Siganushka\OrderBundle\Model\OrderItemSubjectInterface: App\Entity\ProductVariant
```

未配置该项时，Doctrine 在加载映射时会抛出 `Class "...\OrderItemSubjectInterface" does not exist`。

### 实体

组件只提供映射超类，需要在项目中继承：

```php
// ./src/Entity/Order.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Siganushka\OrderBundle\Entity\AbstractOrder;

#[ORM\Entity]
class Order extends AbstractOrder
{
}
```

`OrderItem`、`OrderAdjustment` 同理，分别继承 `AbstractOrderItem`、`AbstractOrderAdjustment`。

> 订单条目的商品资源关联为 `ManyToOne`（`onDelete: SET NULL`），因此商品被删除后历史订单仍保留快照字段（`title`、`subtitle`、`price`、`img`）。

更新数据库结构：

```bash
$ php bin/console doctrine:schema:update --force
```

### 状态流转

订单状态由 Symfony Workflow 管理（工作流名称 `order`，标记字段 `state`）：

| 当前状态     | 允许的流转                        | 目标状态     |
| ------------ | --------------------------------- | ------------ |
| `pending`    | `confirm`                         | `processing` |
| `pending`    | `cancel` / `expire`               | `cancelled`  |
| `processing` | `ship`                            | `shipping`   |
| `processing` | `cancel` / `refund`               | `cancelled`  |
| `shipping`   | `deliver`                         | `completed`  |

在业务代码中通过工作流推进状态：

```php
$workflow->apply($order, 'confirm');
```

订单总价为 `0` 时，`OrderCheckFreeListener` 会在持久化前自动确认订单。

### 金额

- `itemsTotal`、`adjustmentsTotal`、`total` 由实体在刷新前（`preFlush`）自动重算，无需手工维护
- 金额统一以「分」为单位的整数存储

### 库存

- 下单持久化前由 `OrderStockModifierListener` 扣减库存，订单取消时归还
- 商品资源需实现 `Model\StockableInterface`（`availableStock()` / `decrementStock()` / `incrementStock()`）
- 库存操作要求外层存在事务，且按确定性顺序加锁；库存不足时抛出 `OutOfStockException`，控制器会转换为 `409 Conflict`

### 数量限额

- `Model\LimitableInterface::getQuantityLimit()` 返回 `Model\QuantityLimit` 或 `null`（不限）
- `QuantityLimit::perItem()` 由 `OrderItemType` 校验单行数量
- `QuantityLimit::perGroup()` 按 `groupKey` 汇总校验，由 `OrderType` 在条目集合层面校验

### 过期取消

配置 `order_expire_transport` 后，订单创建会投递 `OrderExpireMessage`，到期后自动取消未支付订单：

```yaml
siganushka_order:
    # ...
    order_expire_transport: async
    order_expire_seconds: 1800
```

需要安装 `symfony/messenger`；EntityManager 清空时会同步清理待处理消息。

### 路由

```yaml
# ./config/routes.yaml

siganushka_order:
    resource: '@SiganushkaOrderBundle/config/routes.php'
    prefix: /api
    stateless: true
```

| 方法            | 路径                 | 说明                                |
| --------------- | -------------------- | ----------------------------------- |
| `GET`           | `/orders`            | 订单列表                            |
| `POST`          | `/orders`            | 创建订单（库存不足返回 `409`）       |
| `GET`           | `/orders/{number}`   | 订单详情                            |
| `PUT` / `PATCH` | `/orders/{number}`   | 更新订单                            |
| `DELETE`        | `/orders/{number}`   | 删除订单                            |

订单编号支持数字、字母、`-` 与 `_`。

列表筛选参数：

- `number`、`note`：模糊匹配
- `state`：状态，可传单个值或数组
- `createdAt[startAt]`、`createdAt[endAt]`：创建时间范围
- `page`、`size`：分页

### Model

`src/Model` 下的抽象定义了订单条目与商品资源之间的契约，订单模块只依赖这些接口完成快照、库存与数量限制，具体实现由各应用提供。

- `OrderItemSubjectInterface`：订单条目对应的商品资源。`getSubjectIdentifier()` 返回资源唯一标识；`getSubjectSnapshot()` 返回下单时的数据快照，保证源数据（如价格、名称）变更后历史订单不受影响。
- `OrderItemSubjectSnapshot`：商品资源快照的不可变载体，承载订单条目需要冗余存储的标题、副标题、价格和图片。
- `StockableInterface`：库存契约。`availableStock()` 返回可售库存，下单时扣减、订单取消时归还（`decrementStock()` / `incrementStock()`，由 `OrderStockModifierListener` 触发）。
- `LimitableInterface`：数量限额契约，`getQuantityLimit()` 返回 `QuantityLimit` 或 `null`（不限）。
- `QuantityLimit`：限额值对象。`QuantityLimit::perItem()` 表示限额作用于单个订单行，由 `OrderItemType` 校验；`QuantityLimit::perGroup()` 表示限额作用于 `groupKey` 相同的订单行合计，由 `OrderType` 在校验整个条目集合时汇总校验。
