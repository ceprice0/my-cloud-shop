targetScope = 'resourceGroup'

@description('Name of the existing Azure App Service plan used by the web app.')
param appServicePlanName string

@description('Name for the autoscale setting.')
param autoscaleSettingName string = 'cloudcart-appservice-autoscale'

@description('Minimum and maximum App Service instances are intentionally bounded to control cost.')
param minimumInstances string = '1'
param maximumInstances string = '3'

resource appServicePlan 'Microsoft.Web/serverfarms@2022-09-01' existing = {
  name: appServicePlanName
}

resource autoscaleSetting 'Microsoft.Insights/autoscaleSettings@2022-10-01' = {
  name: autoscaleSettingName
  location: resourceGroup().location
  properties: {
    enabled: true
    targetResourceUri: appServicePlan.id
    profiles: [
      {
        name: 'CPU-based scaling'
        capacity: {
          minimum: minimumInstances
          maximum: maximumInstances
          default: minimumInstances
        }
        rules: [
          {
            metricTrigger: {
              metricName: 'CpuPercentage'
              metricNamespace: 'Microsoft.Web/serverfarms'
              metricResourceUri: appServicePlan.id
              timeGrain: 'PT1M'
              statistic: 'Average'
              timeWindow: 'PT5M'
              timeAggregation: 'Average'
              operator: 'GreaterThan'
              threshold: 70
              dividePerInstance: false
            }
            scaleAction: {
              direction: 'Increase'
              type: 'ChangeCount'
              value: '1'
              cooldown: 'PT5M'
            }
          }
          {
            metricTrigger: {
              metricName: 'CpuPercentage'
              metricNamespace: 'Microsoft.Web/serverfarms'
              metricResourceUri: appServicePlan.id
              timeGrain: 'PT1M'
              statistic: 'Average'
              timeWindow: 'PT10M'
              timeAggregation: 'Average'
              operator: 'LessThan'
              threshold: 30
              dividePerInstance: false
            }
            scaleAction: {
              direction: 'Decrease'
              type: 'ChangeCount'
              value: '1'
              cooldown: 'PT10M'
            }
          }
        ]
      }
    ]
  }
}
